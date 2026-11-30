window.DigitalSignageNotificationSounds = (() => {
  const presets = {
    chime: [
      {frequency: 659.25, offset: 0, duration: 0.18},
      {frequency: 783.99, offset: 0.12, duration: 0.24}
    ],
    double: [
      {frequency: 880, offset: 0, duration: 0.14},
      {frequency: 880, offset: 0.2, duration: 0.14}
    ],
    bell: [
      {frequency: 880, offset: 0, duration: 0.55},
      {frequency: 1318.51, offset: 0.02, duration: 0.42}
    ]
  };

  const normalizeVolume = (value) => {
    const volume = Number(value);
    return Number.isFinite(volume) ? Math.max(0, Math.min(100, volume)) / 100 : 1;
  };

  return Object.freeze({
    normalizeVolume,
    play(sound, audioContext, volume = 100) {
      const volumeMultiplier = normalizeVolume(volume);
      if (volumeMultiplier === 0) {
        return;
      }

      const notes = presets[sound] || presets.chime;
      const startTime = audioContext.currentTime;

      notes.forEach((note) => {
        const oscillator = audioContext.createOscillator();
        const gainNode = audioContext.createGain();
        const noteStart = startTime + note.offset;
        const noteEnd = noteStart + note.duration;

        oscillator.type = 'sine';
        oscillator.frequency.setValueAtTime(note.frequency, noteStart);
        gainNode.gain.setValueAtTime(0.0001, noteStart);
        gainNode.gain.exponentialRampToValueAtTime(0.4 * volumeMultiplier, noteStart + 0.02);
        gainNode.gain.exponentialRampToValueAtTime(0.0001, noteEnd);
        oscillator.connect(gainNode);
        gainNode.connect(audioContext.destination);
        oscillator.start(noteStart);
        oscillator.stop(noteEnd);
      });
    }
  });
})();
