import { createPicker } from '../src/picker.js';

class PickerClosed extends Error {}

function makePicker(version, result) {
  const options = {};
  const builder = {
    setMultiSelect(value) { options.multi = value; return this; },
    setMimeTypeFilter(value) { options.mimeTypes = value; return this; },
    allowDirectories(value) { options.directories = value; return this; },
    startAt(value) { options.path = value; return this; },
    addButton(value) { options.button = value; return this; },
    build() { return { pick: () => result() }; },
  };
  const picker = createPicker((title) => {
    options.title = title;
    return builder;
  }, version > 4 ? PickerClosed : null);
  return { picker, options };
}

Deno.test('picker configures a single folder selection and returns the selected path', async () => {
  globalThis.t = () => 'Choose';
  for (const version of [4, 5, 7, 8]) {
    const { picker, options } = makePicker(version, async () => '/a/b/c/d');
    const path = await picker('Select folder', ['httpd/unix-directory'], true, '/a/b');
    if (path !== '/a/b/c/d' || options.multi !== false || !options.directories
      || options.path !== '/a/b' || options.mimeTypes[0] !== 'httpd/unix-directory'
      || (version > 4 ? options.button?.label !== 'Choose' : options.button !== undefined)) {
      throw new Error(`Incorrect folder picker configuration for version ${version}`);
    }
  }
});

Deno.test('picker distinguishes cancellation from errors', async () => {
  globalThis.t = () => 'Choose';
  for (const version of [5, 7, 8]) {
    const cancelled = makePicker(version, async () => { throw new PickerClosed(); });
    if (await cancelled.picker('Choose sound file', ['audio/mpeg'], false) !== null) {
      throw new Error(`Cancellation must not select a file for version ${version}`);
    }
  }
  const failed = makePicker(7, async () => { throw new Error('Unavailable'); });
  try {
    await failed.picker('Choose sound file', ['audio/mpeg'], false);
    throw new Error('Expected the picker error to propagate');
  } catch (error) {
    if (error.message !== 'Unavailable') {
      throw error;
    }
  }
});
