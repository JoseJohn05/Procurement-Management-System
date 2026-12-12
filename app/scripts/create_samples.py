#!/usr/bin/env python3
"""Generate valid sample upload documents for testing the system."""
import base64
import os

OUT = os.path.join(os.path.dirname(__file__), '..', 'docs', 'samples')
os.makedirs(OUT, exist_ok=True)


def pdf_escape(text):
    return text.replace('\\', '\\\\').replace('(', '\\(').replace(')', '\\)')


def make_pdf(filename, title, lines):
    content_lines = ['BT', '/F1 16 Tf', '50 750 Td', '(' + pdf_escape(title) + ') Tj']
    content_lines.append('/F1 10 Tf')
    for line in lines:
        content_lines.append('0 -20 Td')
        content_lines.append('(' + pdf_escape(line) + ') Tj')
    content_lines.append('ET')
    stream = ('\n'.join(content_lines) + '\n').encode('latin-1', 'replace')

    objects = []
    objects.append(b'<< /Type /Catalog /Pages 2 0 R >>')
    objects.append(b'<< /Type /Pages /Kids [3 0 R] /Count 1 >>')
    objects.append(b'<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] '
                   b'/Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>')
    objects.append(b'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>')
    objects.append(b'<< /Length ' + str(len(stream)).encode() + b' >>\nstream\n' + stream + b'endstream')

    pdf = bytearray(b'%PDF-1.4\n')
    offsets = []
    for number, obj in enumerate(objects, start=1):
        offsets.append(len(pdf))
        pdf += str(number).encode() + b' 0 obj\n' + obj + b'\nendobj\n'

    xref_offset = len(pdf)
    pdf += b'xref\n0 ' + str(len(objects) + 1).encode() + b'\n'
    pdf += b'0000000000 65535 f \n'
    for offset in offsets:
        pdf += ('%010d 00000 n \n' % offset).encode()
    pdf += b'trailer\n<< /Size ' + str(len(objects) + 1).encode() + b' /Root 1 0 R >>\n'
    pdf += b'startxref\n' + str(xref_offset).encode() + b'\n%%EOF\n'

    path = os.path.join(OUT, filename)
    with open(path, 'wb') as handle:
        handle.write(pdf)
    print('created', filename)


make_pdf('company-registration-certificate.pdf', 'SAMPLE - COMPANY REGISTRATION CERTIFICATE', [
    'SAMPLE DOCUMENT - NOT VALID FOR REAL PROCUREMENT',
    'Company: Example Supplies Limited',
    'Registration number: REG-SAMPLE-001',
    'Country: Malawi',
    'Issued: 01 January 2026',
])

make_pdf('tax-clearance-certificate.pdf', 'SAMPLE - TAX CLEARANCE CERTIFICATE', [
    'SAMPLE DOCUMENT - NOT VALID FOR REAL PROCUREMENT',
    'Tax payer: Example Supplies Limited',
    'TIN: 0000000000',
    'Period: January - December 2026',
    'Issued by: Sample Tax Authority',
])

make_pdf('supplier-certificate-iso.pdf', 'SAMPLE - QUALITY CERTIFICATE', [
    'SAMPLE DOCUMENT - NOT VALID FOR REAL PROCUREMENT',
    'Awarded to: Example Supplies Limited',
    'Standard: ISO 9001 (sample)',
    'Certificate number: SAMPLE-ISO-001',
    'Valid until: 31 December 2027',
])

make_pdf('tender-document-bldy-01.pdf', 'SAMPLE - TENDER DOCUMENT', [
    'SAMPLE DOCUMENT - NOT VALID FOR REAL PROCUREMENT',
    'Project: Blantyre Office Extension',
    'Reference: BLDY-01',
    'Scope: Supply of building materials',
    'Closing date: 31 December 2026',
])

make_pdf('supplier-invoice-sample.pdf', 'SAMPLE - SUPPLIER INVOICE', [
    'SAMPLE DOCUMENT - NOT VALID FOR REAL PROCUREMENT',
    'Invoice number: INV-SAMPLE-001',
    'Supplier: Example Supplies Limited',
    'Description: Building materials',
    'Amount: MWK 1,000,000.00',
])

png = base64.b64decode(
    'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='
)
with open(os.path.join(OUT, 'profile-picture.png'), 'wb') as handle:
    handle.write(png)
print('created profile-picture.png')
