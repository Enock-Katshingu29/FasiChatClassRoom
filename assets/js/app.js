document.querySelectorAll('[data-message-list]').forEach((list) => {
  list.scrollTop = list.scrollHeight;
});

document.querySelectorAll('[data-voice-form]').forEach((form) => {
  const button = form.querySelector('.voice-record');

  if (!button || !navigator.mediaDevices || !window.MediaRecorder) {
    if (button) button.hidden = true;
    return;
  }

  let recorder = null;
  let chunks = [];
  let stream = null;

  button.addEventListener('click', async () => {
    if (recorder && recorder.state === 'recording') {
      recorder.stop();
      return;
    }

    stream = await navigator.mediaDevices.getUserMedia({ audio: true });
    recorder = new MediaRecorder(stream);
    chunks = [];

    recorder.addEventListener('dataavailable', (event) => {
      chunks.push(event.data);
    });

    recorder.addEventListener('stop', async () => {
      stream.getTracks().forEach((track) => track.stop());
      const data = new FormData(form);
      data.set('contenu', '');
      data.set(
        'fichier',
        new Blob(chunks, { type: recorder.mimeType }),
        'message-vocal.webm'
      );

      const response = await fetch(form.action, {
        method: 'POST',
        body: data
      });

      if (response.ok) {
        window.location.reload();
        return;
      }

      button.textContent = 'Audio';
      button.classList.remove('recording');
      window.alert(await response.text());
    });

    recorder.start();
    button.textContent = 'Arreter';
    button.classList.add('recording');
  });
});
