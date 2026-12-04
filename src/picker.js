export function createPicker(getFilePickerBuilder, FilePickerClosed) {
  return async function pick(title, mimeTypes, directories, startAt) {
    const builder = getFilePickerBuilder(title)
      .setMultiSelect(false)
      .setMimeTypeFilter(mimeTypes)
      .allowDirectories(directories);

    if (startAt) {
      builder.startAt(startAt);
    }
    if (FilePickerClosed) {
      builder.addButton({ label: t('core', 'Choose'), callback: () => {} });
    }

    try {
      return await builder.build().pick();
    } catch (error) {
      if (FilePickerClosed && error instanceof FilePickerClosed) {
        return null;
      }
      throw error;
    }
  };
}
