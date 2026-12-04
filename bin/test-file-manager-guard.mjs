/**
 * Offline detection harness mirroring LN_File_Manager_Guard heuristics.
 * Run: node bin/test-file-manager-guard.mjs
 */

const blockedSlugs = [
  'wp-file-manager',
  'wp-file-manager-pro',
  'file-manager',
  'file-manager-advanced',
  'file-manager-advanced-pro',
  'advanced-file-manager',
  'filester',
  'filester-file-manager',
  'elfinder',
  'wp-elfinder',
  'library-filemanager',
  'responsive-filemanager',
  'tiny-file-manager',
  'tinyfilemanager',
  'filemanager',
  'file-manager-permissions',
  'bit-file-manager',
  'ninja-file-manager',
  'pvt-file-manager',
  'fs-filemanager',
  'wp-filemanager',
  'wp-file-manager-elementor',
];

const allow = new Set([
  'filebird',
  'filebird-pro',
  'download-manager',
  'wordpress-download-manager',
  'media-library-file-size',
  'media-file-renamer',
  'enable-media-replace',
  'wp-file-upload',
  'drag-and-drop-multiple-file-upload-contact-form-7',
  'wpforms',
  'formidable',
]);

function normalizeSlug(pluginFile) {
  pluginFile = String(pluginFile).replace(/\\/g, '/').replace(/^\/+|\/+$/g, '');
  if (!pluginFile) return '';
  if (pluginFile.includes('/')) return pluginFile.split('/')[0].toLowerCase();
  if (/\.php$/i.test(pluginFile)) return pluginFile.replace(/\.php$/i, '').toLowerCase();
  return pluginFile.toLowerCase();
}

function slugMatches(slug) {
  slug = String(slug).toLowerCase().replace(/\\/g, '/');
  const base = normalizeSlug(slug);
  if (allow.has(base)) return false;
  const patterns = [
    /file[\s_-]*manager/,
    /filemanager/,
    /(^|\/|-)elfinder($|\/|-)/,
    /(^|\/|-)filester($|\/|-)/,
    /tiny[\s_-]*file[\s_-]*manager/,
    /responsive[\s_-]*filemanager/,
  ];
  return patterns.some((p) => p.test(slug));
}

function textMatchesName(text) {
  text = String(text || '').trim();
  if (!text) return false;
  const patterns = [
    /^\s*(wp\s*)?file\s*manager(\s|$|pro|advanced)/i,
    /advanced\s+file\s*manager/i,
    /file\s*manager\s+advanced/i,
    /filester/i,
    /tiny\s*file\s*manager/i,
    /elfinder/i,
    /responsive\s*file\s*manager/i,
    /bit\s*file\s*manager/i,
    /ninja\s*file\s*manager/i,
  ];
  return patterns.some((p) => p.test(text));
}

function descriptionConfirms(description) {
  description = String(description || '').toLowerCase();
  if (!description) return false;
  const signals = [
    'elfinder',
    'file manager',
    'filemanager',
    'manage files and folders',
    'manage your wordpress files',
    'wordpress file system',
    'edit files directly',
    'ftp alternative',
    'online file manager',
    'code editor for files',
  ];
  return signals.some((s) => description.includes(s));
}

function nameOrSlugSuggests(name, slug) {
  const hay = `${name} ${slug}`.toLowerCase();
  return (
    (hay.includes('file') && hay.includes('manager')) ||
    hay.includes('filemanager') ||
    hay.includes('elfinder') ||
    hay.includes('filester')
  );
}

function authorKnown(author) {
  author = String(author || '').toLowerCase();
  return ['mndpsingh287', 'webdesi9', 'bit apps', 'bitpress', 'file manager', 'ninjateam'].some((v) =>
    author.includes(v)
  );
}

function isBlocked(pluginFile, headers = {}) {
  const slug = normalizeSlug(pluginFile);
  if (!slug) return false;
  if (slug.startsWith('launchnest') || String(pluginFile).includes('wp-security.php')) return false;
  if (allow.has(slug)) return false;
  if (blockedSlugs.includes(slug)) return true;
  if (slugMatches(slug) || slugMatches(pluginFile)) return true;

  const name = headers.Name || '';
  const description = headers.Description || '';
  const author = headers.Author || headers.AuthorName || '';
  const textDomain = headers.TextDomain || '';

  if (textMatchesName(name) || textMatchesName(textDomain)) return true;
  if (descriptionConfirms(description) && nameOrSlugSuggests(name, slug)) return true;
  if (authorKnown(author) && nameOrSlugSuggests(name, slug)) return true;
  return false;
}

function packageOrSlugIsBlocked(packageRef) {
  packageRef = String(packageRef).toLowerCase().replace(/\\/g, '/');
  if (!packageRef) return false;
  if (isBlocked(packageRef)) return true;
  for (const slug of blockedSlugs) {
    if (packageRef.includes(slug)) {
      if (/filebird|download-manager|media-file|file-upload/i.test(packageRef)) continue;
      return true;
    }
  }
  if (
    /file[\s_-]*manager|filemanager|filester|(^|\/|-)elfinder($|\/|-)/i.test(packageRef) &&
    !/filebird|download-manager|media-file|file-upload/i.test(packageRef)
  ) {
    return true;
  }
  return false;
}

function wordpressOrgPluginBlocked(url) {
  const m = String(url).match(/downloads\.wordpress\.org\/plugin\/([a-z0-9-]+)/i);
  if (!m) return false;
  const slug = m[1].replace(/\..*$/, '').toLowerCase();
  return isBlocked(slug);
}

const expectBlocked = [
  ['wp-file-manager/file_folder_manager.php', { Name: 'WP File Manager' }],
  ['file-manager/file-manager.php', { Name: 'File Manager', Author: 'Bit Apps' }],
  ['file-manager-advanced/file_manager_advanced.php', { Name: 'File Manager Advanced' }],
  ['filester/filester.php', { Name: 'Filester' }],
  ['custom-fm/app.php', { Name: 'WP File Manager Pro', Description: 'Online file manager with elFinder' }],
  ['custom-file-manager/plugin.php', { Name: 'Server Tools', Description: 'FTP alternative file manager for WordPress files', Author: 'mndpsingh287' }],
];

const expectAllowed = [
  ['filebird/filebird.php', { Name: 'FileBird', Description: 'Media library folders' }],
  ['akismet/akismet.php', { Name: 'Akismet Anti-Spam', Description: 'Spam protection' }],
  ['woocommerce/woocommerce.php', { Name: 'WooCommerce' }],
  ['download-manager/wpdm.php', { Name: 'Download Manager', Description: 'Share digital downloads' }],
  ['launchnest-security/wp-security.php', { Name: 'LaunchNest Security' }],
  ['wp-file-upload/wordpress_file_upload.php', { Name: 'Wordpress File Upload' }],
  ['media-file-renamer/media-file-renamer.php', { Name: 'Media File Renamer' }],
];

const expectBlockedPackages = [
  'https://downloads.wordpress.org/plugin/wp-file-manager.7.2.8.zip',
  'https://downloads.wordpress.org/plugin/file-manager-advanced.2.3.4.zip',
  '/tmp/filester.zip',
];

const expectAllowedPackages = [
  'https://downloads.wordpress.org/plugin/filebird.6.3.1.zip',
  'https://downloads.wordpress.org/plugin/download-manager.3.3.07.zip',
  'https://downloads.wordpress.org/plugin/wp-file-upload.4.24.3.zip',
];

let fail = 0;
for (const [file, headers] of expectBlocked) {
  if (!isBlocked(file, headers)) {
    console.error('[FAIL] expected blocked:', file);
    fail++;
  } else {
    console.log('[PASS] blocked:', file);
  }
}
for (const [file, headers] of expectAllowed) {
  if (isBlocked(file, headers)) {
    console.error('[FAIL] expected allowed:', file);
    fail++;
  } else {
    console.log('[PASS] allowed:', file);
  }
}
for (const url of expectBlockedPackages) {
  const blocked = packageOrSlugIsBlocked(url) || wordpressOrgPluginBlocked(url);
  if (!blocked) {
    console.error('[FAIL] expected blocked package:', url);
    fail++;
  } else {
    console.log('[PASS] blocked package:', url);
  }
}
for (const url of expectAllowedPackages) {
  const blocked = packageOrSlugIsBlocked(url) || wordpressOrgPluginBlocked(url);
  if (blocked) {
    console.error('[FAIL] expected allowed package:', url);
    fail++;
  } else {
    console.log('[PASS] allowed package:', url);
  }
}

if (fail) {
  console.error(`\n${fail} failure(s)`);
  process.exit(1);
}
console.log('\nAll detection checks passed.');