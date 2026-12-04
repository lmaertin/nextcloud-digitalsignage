const source = await Deno.readTextFile(new URL('../js/settings.js', import.meta.url));

Deno.test('folder picker retains a deeply nested path and leaves it unchanged on cancellation', async () => {
  const folder = { value: '/old' };
  const status = { textContent: '' };
  const pathLabel = { textContent: '/old' };
  let selectedPath = '/one/two/three/four';
  let startAt;
  const document = {
    querySelector: () => null,
    addEventListener: () => {},
    getElementById: (id) => ({
      'preset-image-folder': folder,
      'preset-folder-path': pathLabel,
      'preset-folder-status': status,
    })[id],
  };
  const window = {
    DigitalSignagePicker: async (_title, _mimeTypes, _directories, path) => {
      startAt = path;
      return selectedPath;
    },
  };
  const choose = new Function('document', 'window', `${source}\nreturn choosePresetFolder;`)(document, window);

  await choose();
  if (startAt !== '/old' || folder.value !== '/one/two/three/four' || pathLabel.textContent !== folder.value) {
    throw new Error('The selected folder was not retained');
  }
  selectedPath = null;
  await choose();
  if (folder.value !== '/one/two/three/four' || pathLabel.textContent !== folder.value) {
    throw new Error('Cancelling changed the selected folder');
  }
});
