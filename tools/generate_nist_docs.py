from pathlib import Path
from zipfile import ZIP_DEFLATED, ZipFile
from xml.etree.ElementTree import Element, SubElement, tostring


ROOT = Path(__file__).resolve().parents[1]
DATE = '11 December 2026 (Asia/Manila)'
W = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main'
R = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships'
PKG = 'http://schemas.openxmlformats.org/package/2006/relationships'
CT = 'http://schemas.openxmlformats.org/package/2006/content-types'


def tag(name):
    return f'{{{W}}}{name}'


def paragraph(parent, text='', style=None):
    p = SubElement(parent, tag('p'))
    if style:
        ppr = SubElement(p, tag('pPr'))
        SubElement(ppr, tag('pStyle'), {tag('val'): style})
    run = SubElement(p, tag('r'))
    t = SubElement(run, tag('t'))
    t.text = text
    return p


def cell(parent, text, width, header=False):
    tc = SubElement(parent, tag('tc'))
    tcpr = SubElement(tc, tag('tcPr'))
    SubElement(tcpr, tag('tcW'), {tag('w'): str(width), tag('type'): 'dxa'})
    p = SubElement(tc, tag('p'))
    r = SubElement(p, tag('r'))
    if header:
        rpr = SubElement(r, tag('rPr'))
        SubElement(rpr, tag('b'))
    else:
        rpr = SubElement(r, tag('rPr'))
    SubElement(rpr, tag('sz'), {tag('val'): '16'})
    SubElement(r, tag('t')).text = text
    return tc


def table(parent, rows):
    tbl = SubElement(parent, tag('tbl'))
    tblpr = SubElement(tbl, tag('tblPr'))
    SubElement(tblpr, tag('tblW'), {tag('w'): '0', tag('type'): 'auto'})
    borders = SubElement(tblpr, tag('tblBorders'))
    for edge in ['top', 'left', 'bottom', 'right', 'insideH', 'insideV']:
        SubElement(borders, tag(edge), {tag('val'): 'single', tag('sz'): '4', tag('space'): '0', tag('color'): 'A6A6A6'})
    widths = [1200, 1600, 2200, 1800, 4500, 1300, 1400] if len(rows[0]) == 7 else [3000] * len(rows[0])
    grid = SubElement(tbl, tag('tblGrid'))
    for width in widths:
        SubElement(grid, tag('gridCol'), {tag('w'): str(width)})
    for row_index, values in enumerate(rows):
        tr = SubElement(tbl, tag('tr'))
        for index, value in enumerate(values):
            cell(tr, str(value), widths[index], header=(row_index == 0))
    return tbl


def make_document(filename, title, subtitle, blocks, landscape=False):
    document = Element(tag('document'))
    body = SubElement(document, tag('body'))
    paragraph(body, title, 'Title')
    paragraph(body, subtitle, 'Subtitle')
    for kind, content in blocks:
        if kind == 'h1':
            paragraph(body, content, 'Heading1')
        elif kind == 'h2':
            paragraph(body, content, 'Heading2')
        elif kind == 'table':
            table(body, content)
        elif kind == 'bullet':
            paragraph(body, '• ' + content)
        else:
            paragraph(body, content)
    sect = SubElement(body, tag('sectPr'))
    page = {'w': '15840', 'h': '12240', 'orient': 'landscape'} if landscape else {'w': '12240', 'h': '15840'}
    SubElement(sect, tag('pgSz'), {tag('w'): page['w'], tag('h'): page['h'], **({tag('orient'): page['orient']} if landscape else {})})
    margin = '600' if landscape else '900'
    SubElement(sect, tag('pgMar'), {tag('top'): margin, tag('right'): margin, tag('bottom'): margin, tag('left'): margin, tag('header'): '450', tag('footer'): '450', tag('gutter'): '0'})

    styles = Element(tag('styles'))
    for name, size, bold in [('Normal', '20', False), ('Title', '34', True), ('Subtitle', '22', False), ('Heading1', '28', True), ('Heading2', '23', True)]:
        style = SubElement(styles, tag('style'), {tag('type'): 'paragraph', tag('styleId'): name})
        SubElement(style, tag('name'), {tag('val'): name})
        ppr = SubElement(style, tag('pPr'))
        SubElement(ppr, tag('spacing'), {tag('after'): '140', tag('line'): '276', tag('lineRule'): 'auto'})
        rpr = SubElement(style, tag('rPr'))
        if bold:
            SubElement(rpr, tag('b'))
        SubElement(rpr, tag('sz'), {tag('val'): size})
        SubElement(rpr, tag('szCs'), {tag('val'): size})

    content_types = Element(f'{{{CT}}}Types')
    SubElement(content_types, f'{{{CT}}}Default', {'Extension': 'rels', 'ContentType': 'application/vnd.openxmlformats-package.relationships+xml'})
    SubElement(content_types, f'{{{CT}}}Default', {'Extension': 'xml', 'ContentType': 'application/xml'})
    SubElement(content_types, f'{{{CT}}}Override', {'PartName': '/word/document.xml', 'ContentType': 'application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml'})
    SubElement(content_types, f'{{{CT}}}Override', {'PartName': '/word/styles.xml', 'ContentType': 'application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml'})
    rels = Element(f'{{{PKG}}}Relationships')
    SubElement(rels, f'{{{PKG}}}Relationship', {'Id': 'rId1', 'Type': f'{R}/officeDocument', 'Target': 'word/document.xml'})
    doc_rels = Element(f'{{{PKG}}}Relationships')
    SubElement(doc_rels, f'{{{PKG}}}Relationship', {'Id': 'rId1', 'Type': f'{R}/styles', 'Target': 'styles.xml'})

    output = ROOT / filename
    with ZipFile(output, 'w', ZIP_DEFLATED) as package:
        package.writestr('[Content_Types].xml', tostring(content_types, encoding='utf-8', xml_declaration=True))
        package.writestr('_rels/.rels', tostring(rels, encoding='utf-8', xml_declaration=True))
        package.writestr('word/document.xml', tostring(document, encoding='utf-8', xml_declaration=True))
        package.writestr('word/styles.xml', tostring(styles, encoding='utf-8', xml_declaration=True))
        package.writestr('word/_rels/document.xml.rels', tostring(doc_rels, encoding='utf-8', xml_declaration=True))
    return output


status_rows = [
    ['Evidence ID', 'Security requirement', 'Test scenario', 'Expected result', 'Actual result', 'Status', 'Screenshot'],
    ['E1', 'Authentication rate limit', 'Five wrong passwords, further retry, then correct login after wait', 'HTTP 429 at threshold; normal login after 60 seconds', 'Automated feature test verified 429 and successful login after 61 seconds.', 'PASS', 'Not captured'],
    ['E2', 'Adoption document access', 'Owner, other user, admin, blocked admin, legacy storage migration', 'Owner/admin allowed; other user denied; legacy files private', 'Owner 200; other user 404; admin 200; blocked admin 403. Fake-storage migration moved a legacy file. Live legacy storage not inspected/migrated.', 'NEEDS REVIEW', 'Not captured'],
    ['E3', 'Roles and permissions', 'Public/registered user, admin, superadmin and permission checks', 'Server-side role and permission boundaries enforced', 'Existing and new feature tests passed for role boundaries, admin permission denial, and superadmin access.', 'PASS', 'Not captured'],
    ['E4', 'Production HTTPS/session cookies', 'Production HTTPS, redirect and session cookie attributes', 'HTTPS; Secure, HttpOnly and SameSite=Lax', 'Production endpoint was unavailable in workspace context. Configuration forces secure attributes in production, but deployed response was not verified.', 'NEEDS REVIEW', 'Not captured'],
    ['E5', 'Database backup/restore', 'Dump, restore into separate schema, compare records', 'Restored test schema matches selected integrity checks', 'Not run. Configured MySQL target was not established as a safe disposable environment.', 'NOT TESTED', 'Not captured'],
]

test_blocks = [
    ('h1', '1. Test objectives'),
    ('p', 'Assess five requested Laravel web application controls: failed-login throttling, adoption-document authorization, role/permission enforcement, production HTTPS/session cookies, and database backup/restore.'),
    ('h1', '2. Testing environment'),
    ('p', 'Local project workspace: Laravel 12 / PHP 8.3.14. Automated feature tests used the phpunit.xml in-memory SQLite configuration. Tests did not connect to the configured MySQL deployment. Date: ' + DATE + '.'),
    ('h1', '3. Testing procedures and results'),
    ('table', status_rows),
    ('p', 'Automated command: php artisan test tests/Feature/LoginTest.php tests/Feature/AdoptionDocumentAccessTest.php tests/Feature/AdoptionWorkflowTest.php tests/Feature/AdminTest.php tests/Feature/SuperAdminPanelTest.php. Result: 31 tests passed, 170 assertions. See NIST_IT413_Evidence/automated-test-results.txt.'),
    ('h1', '4. Identified weaknesses and improvements'),
    ('bullet', 'Before: web login had no failed-attempt limiter. After: five failures per normalized email and IP within 60 seconds trigger HTTP 429; rate-limit keys are hashed; success clears the counter.'),
    ('bullet', 'Before: web adoption documents were stored on the public disk and admin pages linked directly to public paths. After: new uploads use private local storage; owner and authorized admin routes stream documents with private/no-store headers; UI no longer exposes storage paths.'),
    ('bullet', 'Existing public adoption files require the documented `php artisan adoptions:secure-documents` operation. Its behavior passed an isolated fake-storage test; it has not run against the deployment.'),
    ('bullet', 'Role checks were already present and are backed by tested middleware and database permissions. No additional roles were created.'),
    ('bullet', 'Production session config now forces Secure, HttpOnly and SameSite=Lax. Railway HTTPS and actual cookie headers still need a production browser check.'),
    ('bullet', 'A MySQL backup/restore procedure is documented. No live dump or restore was performed.'),
    ('h1', '5. Recommendations'),
    ('bullet', 'Deploy the changes to staging, migrate legacy public adoption files, then verify that old public storage URLs return no content and authorized owner/admin routes still work.'),
    ('bullet', 'Use the actual Railway URL to verify HTTPS redirection and Secure, HttpOnly, SameSite=Lax cookie attributes without exposing cookie values.'),
    ('bullet', 'Run and record a MySQL dump and restore against an explicitly separate test schema; compare table and row counts.'),
    ('bullet', 'Capture the requested genuine browser and database screenshots during those operational checks. No screenshots are claimed in this report.'),
]
make_document('NIST_IT413_Security_Testing_Report.docx', 'NIST IT 413 Security Testing Report', 'Animal Shelter Management System — ' + DATE, test_blocks, landscape=True)

implementation_blocks = [
    ('h1', 'Initial security findings'),
    ('p', 'See NIST_IT413_Initial_Security_Assessment.md for the pre-change assessment. Login throttling and document retrieval authorization were missing. Web adoption documents used public storage. Role/permission controls were already present. Production cookie attributes and backup/recovery had not been verified.'),
    ('h1', 'Implementation changes'),
    ('bullet', 'LoginController.php: hash-based email/IP throttling, five failures per minute, 429 message, and successful-login counter reset.'),
    ('bullet', 'PetController.php: web adoption uploads now use the private local disk.'),
    ('bullet', 'AdoptionDocumentController.php and routes/web.php: owner and privileged admin document routes enforce ownership/permission and stream private, non-cacheable content.'),
    ('bullet', 'Admin AdoptionController.php and three Vue adoption pages: send document counts and use authorized routes instead of public file URLs; owners can reach their own documents.'),
    ('bullet', 'SecureAdoptionDocuments.php: maintenance command migrates legacy public files to private storage without changing database records.'),
    ('bullet', 'config/session.php and .env.example: production always forces Secure, HttpOnly and SameSite=Lax; local HTTP development remains configurable.'),
    ('h1', 'Files changed'),
    ('p', 'app/Http/Controllers/Auth/LoginController.php; app/Http/Controllers/AdoptionDocumentController.php (new); app/Http/Controllers/Public/PetController.php; app/Http/Controllers/Public/AccountController.php; app/Http/Controllers/Admin/AdoptionController.php; app/Console/Commands/SecureAdoptionDocuments.php (new); routes/web.php; config/session.php; .env.example; resources/js/pages/Admin/Adoptions/Index.vue; resources/js/pages/Admin/Adoptions/Show.vue; resources/js/pages/Frontend/MyAdoptions.vue; tests/Feature/LoginTest.php; tests/Feature/AdoptionDocumentAccessTest.php (new).'),
    ('h1', 'Verification results'),
    ('p', '31 selected Laravel feature tests passed (170 assertions). `npm run build` passed with Vite after allowing esbuild to spawn. PHP syntax checks and `git diff --check` passed. No migrations, live MySQL operations, deployment updates, or production authentication attempts were made.'),
    ('h1', 'Remaining weaknesses / follow-up'),
    ('bullet', 'Legacy adoption files on the deployment public disk may still be reachable until `php artisan adoptions:secure-documents` is run and verified on that deployment.'),
    ('bullet', 'The configured MySQL server was not used for backup/restore. Follow DATABASE_BACKUP_RESTORE_PROCEDURE.md on an isolated test schema.'),
    ('bullet', 'Production HTTPS and cookie attributes are configuration-level controls only until confirmed in the actual Railway response.'),
    ('bullet', 'No original NIST SSP Word document was present in the workspace. A text-only evidence appendix and final evidence insert were generated; attach them to the institution’s original SSP as needed.'),
]
make_document('NIST_IT413_Security_Implementation_Report.docx', 'NIST IT 413 Security Implementation Report', 'Animal Shelter Management System — ' + DATE, implementation_blocks)

appendix_blocks = [
    ('p', 'Evidence appendix. No original System Security Plan DOCX was found in the workspace. The sections below report actual verification status. No illustrative or fabricated screenshots are included.'),
]
for evidence, title, result, missing in [
    ('Evidence 1', 'Authentication rate-limit test', 'PASS — automated test verified five failed attempts, HTTP 429, and successful authentication after 61 seconds.', 'Requested login, rate-limit and recovery PNG screenshots were not captured.'),
    ('Evidence 2', 'Adoption-document access-control test', 'NEEDS REVIEW — owner/admin and denial behavior passed isolated feature tests; fake-storage migration passed. Deployment legacy files remain unverified.', 'Requested owner document, unauthorized denial and owner access PNG screenshots were not captured.'),
    ('Evidence 3', 'Role/permission test', 'PASS — automated feature tests verified registered-user/admin/superadmin route and permission boundaries.', 'Requested role-session PNG screenshots were not captured.'),
    ('Evidence 4', 'Production HTTPS/session-cookie configuration', 'NEEDS REVIEW — production configuration forces the required cookie flags; deployed HTTPS and cookie headers were not checked.', 'Production HTTPS and cookie inspection PNG screenshots were not captured.'),
    ('Evidence 5', 'Database backup and restore test', 'NOT TESTED — no dump or restore was run; the test database was not provisioned.', 'Backup, restore and restored-data PNG screenshots were not captured.'),
]:
    appendix_blocks.extend([('h1', evidence + ' — ' + title), ('p', result), ('p', missing)])
appendix_blocks.append(('p', 'Supporting automated test output: NIST_IT413_Evidence/automated-test-results.txt. Evidence folder README files identify the exact outstanding artifacts.'))
make_document('NIST_IT413_Evidence_Appendix.docx', 'NIST IT 413 Evidence Appendix', 'Animal Shelter Management System — ' + DATE, appendix_blocks)
make_document('NIST_IT413_Animal_Shelter_Final.docx', 'NIST IT 413 Animal Shelter Security Evidence Insert', 'Animal Shelter Management System — ' + DATE, appendix_blocks)

