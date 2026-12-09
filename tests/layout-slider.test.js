const source = await Deno.readTextFile(new URL('../js/settings.js', import.meta.url));

function createControls(savedRatio) {
  const ids = [
    'content_split_ratio', 'content-split-ratio-value', 'auto_fullscreen_prompt',
    'color_primary', 'color_bg', 'color_text', 'color_gradient_start', 'color_gradient_end',
    'message_bg_color', 'message_bg_opacity', 'message_text_color', 'message_font_size',
    'message_width_percent', 'message_position', 'message_sound', 'message_sound_volume',
    'message_sound_file_path', 'message_sound_clear_file', 'custom_css',
    'preview-message-sound-btn', 'message-sound-file-status',
  ];
  const elements = Object.fromEntries(ids.map((id) => [id, {
    value: '', textContent: '', checked: false, dataset: {}, listeners: {},
    addEventListener(type, callback) { this.listeners[type] = callback; },
  }]));
  elements.content_split_ratio.value = savedRatio;
  elements.message_sound.value = 'none';
  const document = {
    getElementById: (id) => elements[id],
    querySelector: () => null,
    querySelectorAll: () => [],
    addEventListener: () => {},
  };
  let request;
  const fetch = async (_url, options) => {
    request = JSON.parse(options.body);
    return { json: async () => ({ status: 'success' }) };
  };
  const OC = { generateUrl: (path) => path };
  const controls = new Function(
    'document', 'OC', 'fetch', 'setTimeout',
    `${source}\nreturn { initLayoutSlider, resetLayoutToDefaults, saveSettings };`
  )(document, OC, fetch, () => {});
  controls.initLayoutSlider();
  return { elements, ...controls, getRequest: () => request };
}

Deno.test('layout slider keeps and saves the existing slideshow width', async () => {
  const { elements, saveSettings, getRequest } = createControls('35');
  if (elements['content-split-ratio-value'].textContent !== '35%') {
    throw new Error('The saved slideshow width was not displayed');
  }
  const message = { textContent: '', style: {} };
  await saveSettings({ currentTarget: { closest: () => ({ querySelector: () => message }) } });
  if (getRequest().content_split_ratio !== '35') {
    throw new Error('The existing slideshow width was not preserved');
  }
});

Deno.test('layout slider updates its value and resets to the default', () => {
  const { elements, resetLayoutToDefaults } = createControls('35');
  for (const value of ['15', '85']) {
    elements.content_split_ratio.value = value;
    elements.content_split_ratio.listeners.input();
    if (elements['content-split-ratio-value'].textContent !== `${value}%`) {
      throw new Error(`The slider did not display ${value}%`);
    }
  }
  resetLayoutToDefaults();
  if (elements.content_split_ratio.value !== '50'
    || elements['content-split-ratio-value'].textContent !== '50%') {
    throw new Error('The slider did not reset to 50%');
  }
});
