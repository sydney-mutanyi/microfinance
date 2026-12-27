# Add Loan Application Guarantor, Collateral & Document Management

## Objective

Extend the loan application module to capture guarantor information, loan security/collateral details, and required client documents.

Only modify the loan application workflow. Do not change unrelated authentication, dashboards, or payment logic.

---

# 1. Guarantors Module

## Database

Create a `guarantors` table linked to loans.

Fields:

```
id
loan_id
name
phone
id_number
relationship
address
employment_details
business_details
created_at
updated_at
```

Relationship:

```
Loan hasMany Guarantors
Guarantor belongsTo Loan
```

---

## Loan Application Form

Add a **Guarantors** section.

Fields:

- Guarantor Name
- Phone Number
- ID Number
- Relationship with Borrower
- Address
- Employment Details
- Business Details

Allow:

- Adding multiple guarantors to one loan.
- Editing/removing guarantors before loan approval.

---

# 2. Security / Collateral Module

## Database

Create a `collaterals` table linked to loans.

Fields:

```
id
loan_id
security_type
description
estimated_value
ownership_details
created_at
updated_at
```

---

## Security Types

Provide dropdown options:

```
Logbook
Title Deed
Household Items
Electronics
Business Assets
Other
```

---

## Loan Application Form

Add a **Security / Collateral** section.

Fields:

- Security Type
- Description of Security
- Estimated Value
- Ownership Details

Allow:

- Multiple collateral records per loan.
- Editing before approval.

---

# 3. Required Documents Upload

## Database

Create a `loan_documents` table.

Fields:

```
id
loan_id
document_type
file_path
uploaded_by
created_at
updated_at
```

---

## Document Types

Initial supported document:

```
National ID Copy
```

Structure should allow adding more document types later.

---

## Loan Application Form

Add a **Documents** section.

Requirements:

- Allow uploading National ID copy.
- Store uploaded files securely.
- Display uploaded documents on loan details page.
- Allow admin/officer authorized users to view documents.

---

# 4. Loan Details Page

Add new sections:

## Guarantors

Display:

- Name
- Phone
- ID Number
- Relationship
- Address
- Employment/Business details

---

## Security / Collateral

Display:

- Security type
- Description
- Estimated value
- Ownership details

---

## Documents

Display:

- Document name
- Upload date
- View/download action

---

# 5. Permissions

Officer:

- Add guarantors
- Add collateral
- Upload documents
- View information for loans they created

Admin:

- View all guarantors
- View all collateral
- View all documents
- Edit information before approval

Client:

- View own loan-related information only

---

# Verification

Confirm:

- A loan can have multiple guarantors.
- A loan can have multiple collateral records.
- National ID copy uploads successfully.
- Uploaded documents appear on loan details.
- Existing loan approval and repayment workflows continue working.