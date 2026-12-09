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

Deno.test('calendar image picker only requests supported image types and retains selection on cancellation', async () => {
  const imagePath = { value: '' };
  const clearFile = { value: '0' };
  const existingImage = { value: '0' };
  const status = { textContent: '' };
  let selectedPath = '/Logos/signage.png';
  let mimeTypes;
  let directories;
  const document = {
    querySelector: () => null,
    addEventListener: () => {},
    getElementById: (id) => ({
      'preset-calendar-image-path': imagePath,
      'preset-calendar-image-clear-file': clearFile,
      'preset-calendar-image-existing': existingImage,
      'calendar-image-file-status': status,
    })[id],
  };
  const window = {
    DigitalSignagePicker: async (_title, acceptedTypes, allowDirectories) => {
      mimeTypes = acceptedTypes;
      directories = allowDirectories;
      return selectedPath;
    },
  };
  const choose = new Function('document', 'window', `${source}\nreturn chooseCalendarImage;`)(document, window);

  await choose();
  if (imagePath.value !== '/Logos/signage.png'
    || clearFile.value !== '0'
    || existingImage.value !== '0'
    || status.textContent !== imagePath.value
    || directories !== false
    || mimeTypes.join(',') !== 'image/jpeg,image/png,image/gif,image/webp') {
    throw new Error('The image selection was not retained with the expected picker filter');
  }

  selectedPath = null;
  await choose();
  if (imagePath.value !== '/Logos/signage.png' || clearFile.value !== '0' || existingImage.value !== '0') {
    throw new Error('Cancelling changed the selected image');
  }
});
