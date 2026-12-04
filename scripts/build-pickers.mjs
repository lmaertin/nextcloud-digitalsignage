import { build } from 'vite';
import vue from '@vitejs/plugin-vue2';
import { nodePolyfills } from 'vite-plugin-node-polyfills';
import { readFileSync } from 'node:fs';

const { version: appVersion } = JSON.parse(readFileSync('package.json', 'utf8'));

for (const version of [4, 5, 7, 8]) {
  const styles = version < 8 ? `import '@nextcloud/dialogs-${version}/style.css';` : '';
  await build({
    configFile: false,
    // Escape multiline strings without changing their contents.
    esbuild: { supported: { 'template-literal': false } },
    define: {
      appName: JSON.stringify('digitalsignage'),
      appVersion: JSON.stringify(appVersion),
      __VUE_OPTIONS_API__: true,
      __VUE_PROD_DEVTOOLS__: false,
      __VUE_PROD_HYDRATION_MISMATCH_DETAILS__: false,
    },
    resolve: {
      alias: { '@nextcloud/axios': `${process.cwd()}/node_modules/@nextcloud/axios/dist/index.js` },
    },
    plugins: [
      vue(),
      nodePolyfills(),
      {
        name: 'picker-entry',
        resolveId(id) {
          return id === 'virtual:picker-entry' ? '\0picker-entry' : null;
        },
        load(id) {
          return id === '\0picker-entry' ? `
        import { getFilePickerBuilder${version > 4 ? ', FilePickerClosed' : ''} } from '@nextcloud/dialogs-${version}';
        ${styles}
        import { createPicker } from '${process.cwd()}/src/picker.js';
        window.DigitalSignagePicker = createPicker(getFilePickerBuilder, ${version > 4 ? 'FilePickerClosed' : 'null'});
          ` : null;
        },
      },
    ],
    build: {
      outDir: 'js',
      emptyOutDir: false,
      // Avoid nondeterministic CommonJS auto-detection between builds.
      commonjsOptions: { transformMixedEsModules: true, strictRequires: true },
      lib: {
        entry: 'virtual:picker-entry',
        name: 'DigitalSignagePickerBundle',
        formats: ['iife'],
        fileName: () => `picker-${version}.js`,
      },
      rollupOptions: {
        input: 'virtual:picker-entry',
        output: {
          assetFileNames: `picker-${version}.[ext]`,
        },
      },
    },
  });
}
