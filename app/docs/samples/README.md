# Sample upload files

These are **dummy files for testing only**. They are clearly marked “SAMPLE DOCUMENT – NOT VALID FOR REAL PROCUREMENT”. Do not use them for real supplier verification or payments.

| File | Where to upload it |
|---|---|
| `company-registration-certificate.pdf` | Supplier registration → **Company documents** (`documents[]`) |
| `tax-clearance-certificate.pdf` | Supplier registration → **Tax documents** (`tax_documents[]`) |
| `supplier-certificate-iso.pdf` | Supplier registration → **Certificates** (`certificates[]`) |
| `tender-document-bldy-01.pdf` | Tender create → **Tender documents** (`documents[]`) |
| `supplier-invoice-sample.pdf` | Purchase order detail → **Invoice document** (`invoice_file`) |
| `profile-picture.png` | My profile → **Profile picture** (`profile_picture`) |

All files are under the 5 MB upload limit and use accepted extensions (`.pdf`, `.png`).

Regenerate them any time with:

```
python app\scripts\create_samples.py
```

There is currently no upload field on the procurement request form; the `request_attachments` table exists but is not exposed in the UI.
