document.querySelectorAll('[data-message-list]').forEach((list) => {
  list.scrollTop = list.scrollHeight;
});

const sidebar = document.querySelector('.sidebar');
const topbar = document.querySelector('.topbar');

if (sidebar && topbar) {
  const menuButton = document.createElement('button');
  const backdrop = document.createElement('button');
  const mobileViewport = window.matchMedia('(max-width: 760px)');

  sidebar.id ||= 'navigation-principale';
  menuButton.type = 'button';
  menuButton.className = 'mobile-menu-button';
  menuButton.setAttribute('aria-controls', sidebar.id);
  menuButton.setAttribute('aria-expanded', 'false');
  menuButton.innerHTML = [
    '<span aria-hidden="true"></span>',
    '<span aria-hidden="true"></span>',
    '<span aria-hidden="true"></span>',
    '<span class="sr-only">Ouvrir le menu</span>'
  ].join('');

  backdrop.type = 'button';
  backdrop.className = 'sidebar-backdrop';
  backdrop.setAttribute('aria-label', 'Fermer le menu');

  const fermerMenu = () => {
    document.body.classList.remove('sidebar-open');
    menuButton.setAttribute('aria-expanded', 'false');
    menuButton.querySelector('.sr-only').textContent = 'Ouvrir le menu';
    sidebar.inert = mobileViewport.matches;
  };

  const ouvrirMenu = () => {
    document.body.classList.add('sidebar-open');
    menuButton.setAttribute('aria-expanded', 'true');
    menuButton.querySelector('.sr-only').textContent = 'Fermer le menu';
    sidebar.inert = false;
  };

  menuButton.addEventListener('click', () => {
    if (document.body.classList.contains('sidebar-open')) {
      fermerMenu();
      return;
    }

    ouvrirMenu();
  });

  backdrop.addEventListener('click', fermerMenu);
  sidebar.querySelectorAll('a').forEach((link) => {
    link.addEventListener('click', fermerMenu);
  });
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && document.body.classList.contains('sidebar-open')) {
      fermerMenu();
      menuButton.focus();
    }
  });
  mobileViewport.addEventListener('change', () => {
    fermerMenu();
  });

  topbar.prepend(menuButton);
  document.body.append(backdrop);
  document.body.classList.add('sidebar-ready');
  fermerMenu();
}

const formaterDuree = (secondes) => {
  if (!Number.isFinite(secondes) || secondes < 0) return '0:00';

  const minutes = Math.floor(secondes / 60);
  const reste = Math.floor(secondes % 60);

  return `${minutes}:${String(reste).padStart(2, '0')}`;
};

const audioContextClass = window.AudioContext || window.webkitAudioContext;
const offlineAudioContextClass = window.OfflineAudioContext
  || window.webkitOfflineAudioContext;
let audioEnLecture = null;

const analyserSignalEnregistre = async (blob) => {
  if ((!offlineAudioContextClass && !audioContextClass) || blob.size < 200) {
    return blob.size >= 200;
  }

  const contexte = offlineAudioContextClass
    ? new offlineAudioContextClass(1, 1, 48000)
    : new audioContextClass();

  try {
    const contenu = await blob.arrayBuffer();
    const tampon = await contexte.decodeAudioData(contenu.slice(0));
    let pic = 0;
    let sommeCarres = 0;
    let echantillonsMesures = 0;

    for (let canal = 0; canal < tampon.numberOfChannels; canal += 1) {
      const donnees = tampon.getChannelData(canal);
      const pas = Math.max(1, Math.floor(donnees.length / 120000));

      for (let index = 0; index < donnees.length; index += pas) {
        const amplitude = Math.abs(donnees[index]);
        pic = Math.max(pic, amplitude);
        sommeCarres += amplitude * amplitude;
        echantillonsMesures += 1;
      }
    }

    const niveauMoyen = echantillonsMesures > 0
      ? Math.sqrt(sommeCarres / echantillonsMesures)
      : 0;

    return pic >= 0.0005 || niveauMoyen >= 0.00008;
  } catch {
    // Si le navigateur ne sait pas décoder son propre format, le serveur
    // effectuera encore la validation normale du fichier.
    return true;
  } finally {
    if (typeof contexte.close === 'function' && contexte.state !== 'closed') {
      await contexte.close();
    }
  }
};

document.querySelectorAll('[data-voice-player]').forEach((player) => {
  const audio = player.querySelector('audio');
  const button = player.querySelector('.voice-play');
  const icon = button?.querySelector('.bx');
  const canvas = player.querySelector('.voice-waveform');
  const time = player.querySelector('[data-voice-time]');

  if (!audio || !button || !icon || !canvas || !time) return;

  let peaks = Array.from({ length: 44 }, () => 0.08);
  const estMonMessage = Boolean(player.closest('.message.mine'));

  const dessiner = () => {
    const ratio = window.devicePixelRatio || 1;
    const largeur = Math.max(180, canvas.clientWidth);
    const hauteur = Math.max(34, canvas.clientHeight);
    canvas.width = Math.round(largeur * ratio);
    canvas.height = Math.round(hauteur * ratio);
    const contexte = canvas.getContext('2d');

    if (!contexte) return;

    contexte.scale(ratio, ratio);
    contexte.clearRect(0, 0, largeur, hauteur);
    const progression = audio.duration > 0 ? audio.currentTime / audio.duration : 0;
    const espace = largeur / peaks.length;
    const largeurBarre = Math.max(2, espace * 0.58);

    peaks.forEach((peak, index) => {
      const hauteurBarre = Math.max(4, peak * (hauteur - 6));
      const x = index * espace + (espace - largeurBarre) / 2;
      const y = (hauteur - hauteurBarre) / 2;
      contexte.fillStyle = index / peaks.length <= progression
        ? (estMonMessage ? '#ffffff' : '#0084ff')
        : (estMonMessage ? 'rgba(255, 255, 255, 0.48)' : '#8a8d91');
      contexte.beginPath();
      if (typeof contexte.roundRect === 'function') {
        contexte.roundRect(x, y, largeurBarre, hauteurBarre, largeurBarre / 2);
      } else {
        contexte.rect(x, y, largeurBarre, hauteurBarre);
      }
      contexte.fill();
    });
  };

  const actualiserLecture = (enLecture) => {
    icon.className = enLecture ? 'bx bx-pause' : 'bx bx-play';
    button.setAttribute(
      'aria-label',
      enLecture ? 'Mettre le message vocal en pause' : 'Lire le message vocal'
    );
  };

  const chargerOnde = async () => {
    if (!audioContextClass) {
      dessiner();
      return;
    }

    try {
      const reponse = await fetch(audio.currentSrc || audio.src);
      const contenu = await reponse.arrayBuffer();
      const contexteAudio = new audioContextClass();
      const tampon = await contexteAudio.decodeAudioData(contenu.slice(0));
      const donnees = tampon.getChannelData(0);
      const nombreBarres = peaks.length;
      const tailleBloc = Math.max(1, Math.floor(donnees.length / nombreBarres));

      peaks = Array.from({ length: nombreBarres }, (_, index) => {
        const debut = index * tailleBloc;
        const fin = Math.min(donnees.length, debut + tailleBloc);
        let maximum = 0;

        for (let position = debut; position < fin; position += 1) {
          maximum = Math.max(maximum, Math.abs(donnees[position]));
        }

        return Math.max(0.06, Math.min(1, maximum * 2.5));
      });
      await contexteAudio.close();
    } catch {
      peaks = Array.from({ length: 44 }, (_, index) =>
        0.16 + (Math.sin(index * 1.7) + 1) * 0.08
      );
    }

    dessiner();
  };

  audio.addEventListener('loadedmetadata', () => {
    time.textContent = formaterDuree(audio.duration);
    dessiner();
  });
  audio.addEventListener('timeupdate', () => {
    time.textContent = formaterDuree(audio.currentTime);
    dessiner();
  });
  audio.addEventListener('pause', () => {
    actualiserLecture(false);
  });
  audio.addEventListener('ended', () => {
    actualiserLecture(false);
    time.textContent = formaterDuree(audio.duration);
    dessiner();
  });
  audio.addEventListener('error', () => {
    player.classList.add('audio-error');
    time.textContent = 'Audio indisponible';
  });

  button.addEventListener('click', async () => {
    if (audio.paused) {
      if (audioEnLecture && audioEnLecture !== audio) {
        audioEnLecture.pause();
      }

      try {
        await audio.play();
        audioEnLecture = audio;
        actualiserLecture(true);
      } catch {
        player.classList.add('audio-error');
        time.textContent = 'Lecture impossible';
      }
      return;
    }

    audio.pause();
    actualiserLecture(false);
  });

  canvas.addEventListener('click', (event) => {
    if (!Number.isFinite(audio.duration) || audio.duration <= 0) return;

    const rectangle = canvas.getBoundingClientRect();
    const ratio = Math.min(1, Math.max(0, (event.clientX - rectangle.left) / rectangle.width));
    audio.currentTime = ratio * audio.duration;
  });

  if (window.ResizeObserver) {
    new ResizeObserver(dessiner).observe(canvas);
  } else {
    window.addEventListener('resize', dessiner);
  }
  chargerOnde();
});

document.querySelectorAll('[data-voice-form]').forEach((form) => {
  const button = form.querySelector('.voice-record');
  const icon = button?.querySelector('.bx');
  const label = button?.querySelector('.sr-only');

  if (!button || !navigator.mediaDevices || !window.MediaRecorder) {
    if (button) button.hidden = true;
    return;
  }

  let recorder = null;
  let chunks = [];
  let stream = null;
  let contexteAudio = null;
  let analyseur = null;
  let animationNiveau = null;
  let niveauMaximum = 0;

  const definirEtat = (enregistrement) => {
    button.classList.toggle('recording', enregistrement);
    button.setAttribute(
      'aria-label',
      enregistrement ? 'Arrêter l’enregistrement' : 'Enregistrer un message vocal'
    );
    button.title = enregistrement ? 'Arrêter' : 'Message vocal';

    if (label) {
      label.textContent = enregistrement
        ? 'Arrêter l’enregistrement'
        : 'Enregistrer un message vocal';
    }

    if (icon) {
      icon.className = enregistrement
        ? 'bx bx-stop-circle'
        : 'bx bx-microphone';
    }
  };

  button.addEventListener('click', async () => {
    if (recorder && recorder.state === 'recording') {
      recorder.stop();
      return;
    }

    try {
      stream = await navigator.mediaDevices.getUserMedia({
        audio: {
          channelCount: 1,
          echoCancellation: true,
          noiseSuppression: true,
          autoGainControl: true
        }
      });
    } catch {
      window.alert('Impossible d’accéder au microphone.');
      return;
    }

    const typeMime = [
      'audio/webm;codecs=opus',
      'audio/ogg;codecs=opus',
      'audio/webm'
    ].find((type) => MediaRecorder.isTypeSupported(type));
    try {
      recorder = new MediaRecorder(
        stream,
        typeMime ? { mimeType: typeMime, audioBitsPerSecond: 64000 } : undefined
      );
    } catch {
      stream.getTracks().forEach((track) => track.stop());
      window.alert('Ce navigateur ne peut pas enregistrer ce format audio.');
      return;
    }
    chunks = [];
    niveauMaximum = 0;

    if (audioContextClass) {
      try {
        contexteAudio = new audioContextClass();
        if (contexteAudio.state === 'suspended') {
          await contexteAudio.resume();
        }
        const source = contexteAudio.createMediaStreamSource(stream);
        analyseur = contexteAudio.createAnalyser();
        analyseur.fftSize = 1024;
        source.connect(analyseur);
        const niveaux = new Uint8Array(analyseur.fftSize);

        const mesurerNiveau = () => {
          if (!analyseur || recorder?.state !== 'recording') return;

          analyseur.getByteTimeDomainData(niveaux);
          let niveau = 0;

          niveaux.forEach((valeur) => {
            niveau = Math.max(niveau, Math.abs(valeur - 128) / 128);
          });
          niveauMaximum = Math.max(niveauMaximum, niveau);
          button.style.setProperty('--voice-level', String(Math.min(1, niveau * 5)));
          animationNiveau = requestAnimationFrame(mesurerNiveau);
        };

        animationNiveau = requestAnimationFrame(mesurerNiveau);
      } catch {
        contexteAudio = null;
        analyseur = null;
      }
    }

    recorder.addEventListener('dataavailable', (event) => {
      if (event.data.size > 0) chunks.push(event.data);
    });

    recorder.addEventListener('stop', async () => {
      stream.getTracks().forEach((track) => track.stop());
      if (animationNiveau !== null) cancelAnimationFrame(animationNiveau);
      if (contexteAudio && contexteAudio.state !== 'closed') {
        await contexteAudio.close();
      }
      button.style.removeProperty('--voice-level');
      definirEtat(false);
      const blob = new Blob(chunks, { type: recorder.mimeType });
      const contientDuSon = await analyserSignalEnregistre(blob);

      if (!contientDuSon) {
        window.alert(
          'L’enregistrement est silencieux. Vérifiez le microphone choisi dans le navigateur et dans Windows.'
        );
        return;
      }

      const data = new FormData(form);
      data.set('contenu', '');
      const extension = recorder.mimeType.includes('ogg') ? 'ogg' : 'webm';
      data.set('fichier', blob, `message-vocal.${extension}`);

      button.disabled = true;
      if (icon) icon.className = 'bx bx-loader-alt bx-spin';

      try {
        const response = await fetch(form.action, {
          method: 'POST',
          body: data
        });

        if (response.ok) {
          window.location.reload();
          return;
        }

        window.alert(await response.text());
      } catch {
        window.alert('Le message vocal n’a pas pu être envoyé. Vérifiez votre connexion.');
      } finally {
        button.disabled = false;
        if (icon) icon.className = 'bx bx-microphone';
      }
    });

    recorder.start(250);
    definirEtat(true);
  });
});
