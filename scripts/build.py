import re
from pathlib import Path
from io import BytesIO
from zipfile import ZipFile, ZIP_DEFLATED, ZipInfo
from xml.etree import ElementTree as ET
from hashlib import sha256

root = Path(__file__).resolve().parents[1]
package = root / 'pkg_jtforum'
manifest = ET.parse(package / 'pkg_jtforum.xml')
version = manifest.findtext('version')

def archive(directory, extra=None):
    stream = BytesIO()
    with ZipFile(stream, 'w') as target:
        entries = {p.relative_to(directory).as_posix(): p.read_bytes()
                   for p in directory.rglob('*') if p.is_file()}
        entries.update(extra or {})
        for name, data in sorted(entries.items()):
            entry = ZipInfo(name)
            entry.external_attr = 0o100644 << 16
            target.writestr(entry, data, compress_type=ZIP_DEFLATED)
    return stream.getvalue()

children = {}
for item in manifest.findall('files/file'):
    name = item.text.strip()
    folder = root / Path(name).stem
    child = ET.parse(folder / (item.get('id').removeprefix('com_') + '.xml'))
    if child.findtext('version') != version:
        raise ValueError(name)
    children[manifest.find('files').get('folder') + '/' + name] = archive(folder)
out = root / 'dist' / f'pkg_jtforum-{version}.zip'
out.parent.mkdir(exist_ok=True)
out.write_bytes(archive(package, children))
print(sha256(out.read_bytes()).hexdigest(), out.name)

# Keep prereleases out of the stable feed. Generate from the actual artifact.
if re.search(r'-(beta|rc)', version):
    if not re.fullmatch(r'\d+\.\d+\.\d+-(?:beta|rc)\d+', version):
        raise ValueError(version)
    feed = ET.parse(root / 'updates/update.xml')
    update = feed.find('update')
    if '-' in update.findtext('version') or update.findtext('tags/tag') != 'stable':
        raise ValueError('Expected a stable update.xml')
    url = 'https://github.com/JoomTheme-Extensions/JTForum/releases'
    update.find('version').text = version
    update.find('infourl').set('title', 'JT Forum ' + version)
    update.find('infourl').text = f'{url}/tag/v{version}'
    update.find('downloads/downloadurl').text = f'{url}/download/v{version}/{out.name}'
    update.find('tags/tag').text = 'rc' if '-rc' in version else 'beta'
    update.find('sha256').text = sha256(out.read_bytes()).hexdigest()
    feed.write(root / 'updates/beta.xml', encoding='utf-8', xml_declaration=True)
elif re.fullmatch(r'\d+\.\d+\.\d+', version):
    feed = ET.parse(root / 'updates/update.xml')
    update = feed.find('update')
    if update.findtext('element') != 'pkg_jtforum' or update.findtext('tags/tag') != 'stable':
        raise ValueError('Unexpected package or channel')
    if ET.parse(root / 'updates/changelog.xml').findtext('changelog/version') != version:
        raise ValueError('Update the changelog before building')
    url = 'https://github.com/JoomTheme-Extensions/JTForum/releases'
    update.find('version').text = version
    update.find('infourl').set('title', 'JT Forum ' + version)
    update.find('infourl').text = f'{url}/tag/v{version}'
    update.find('downloads/downloadurl').text = f'{url}/download/v{version}/{out.name}'
    update.find('sha256').text = sha256(out.read_bytes()).hexdigest()
    feed.write(root / 'updates/update.xml', encoding='utf-8', xml_declaration=True)
else:
    raise ValueError(version)
