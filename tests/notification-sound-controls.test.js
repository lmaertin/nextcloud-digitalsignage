const source = await Deno.readTextFile(new URL('../js/settings.js', import.meta.url));

function createControls() {
  const ids = [
    'message_sound', 'message_sound_file_path', 'message_sound_clear_file', 'custom-sound-controls',
    'message-sound-file-status', 'preview-message-sound-btn', 'message-sound-preview-status',
    'message_sound_volume', 'message-sound-volume-value', 'choose-message-sound-btn',
    'auto_fullscreen_prompt', 'color_primary', 'color_bg', 'color_text', 'color_gradient_start',
    'color_gradient_end', 'message_bg_color', 'message_bg_opacity', 'message_text_color',
    'message_font_size', 'message_width_percent', 'message_position', 'custom_css',
  ];
  const elements = Object.fromEntries(ids.map((id) => [id, {
    value: '', textContent: '', dataset: {}, listeners: {},
    addEventListener(type, callback) { this.listeners[type] = callback; },
  }]));
  const document = {
    getElementById: (id) => elements[id],
    querySelector: () => null,
    querySelectorAll: () => [],
    addEventListener: () => {},
  };
  let selectedPath;
  const OC = { generateUrl: (path) => path };
  const window = { OC, DigitalSignagePicker: async () => selectedPath };
  let request;
  const fetch = async (_url, options) => {
    request = JSON.parse(options.body);
    return { json: async () => ({ status: 'error', error: 'Select an MP3 or WAV file for the custom sound.' }) };
  };
  elements.message_sound.value = 'custom';
  elements.message_sound_volume.value = '100';
  elements['preview-message-sound-btn'].dataset.hasSavedSound = 'true';
  const save = new Function('document', 'window', 'OC', 'fetch', `${source}\ninitNotificationSoundControls(); return saveSettings;`)(document, window, OC, fetch);
  return {
    elements,
    choose: async (path) => {
      selectedPath = path;
      await elements['choose-message-sound-btn'].listeners.click();
    },
    save,
    getRequest: () => request,
  };
}

Deno.test('saving without a selected file shows the validation error', async () => {
  const { elements, save, getRequest } = createControls();
  elements['preview-message-sound-btn'].dataset.hasSavedSound = 'false';
  const message = { textContent: '', style: {} };
  await save({ currentTarget: { closest: () => ({ querySelector: () => message }) } });
  if (getRequest().message_sound !== 'custom'
    || getRequest().message_sound_file_path !== ''
    || message.textContent !== 'Select an MP3 or WAV file for the custom sound.'
    || message.style.color !== 'red') {
    throw new Error('Missing custom sound was not reported');
  }
});

Deno.test('choosing a file keeps custom sound selected', async () => {
  const { elements, choose } = createControls();
  await choose('/sounds/tone.mp3');
  if (elements.message_sound.value !== 'custom'
    || elements.message_sound_file_path.value !== '/sounds/tone.mp3'
    || elements.message_sound_clear_file.value !== '0'
    || elements['message-sound-file-status'].textContent !== 'tone.mp3'
    || elements['preview-message-sound-btn'].disabled) {
    throw new Error('The selected sound was not retained');
  }
});

Deno.test('cancelling the picker preserves the selected sound', async () => {
  const { elements, choose } = createControls();
  await choose('/sounds/tone.mp3');
  await choose(null);
  if (elements.message_sound_file_path.value !== '/sounds/tone.mp3'
    || elements.message_sound_clear_file.value !== '0') {
    throw new Error('Cancelling changed the selected sound');
  }
});
