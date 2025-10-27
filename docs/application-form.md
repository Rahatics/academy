# Application Form Documentation

## Overview

The application form allows users to apply to become members of Saimum Shilpigosthi. The form collects personal information, skills, experience, and motivation for joining the organization.

## Form Fields

### Personal Information
1. **Name** (required) - Applicant's full name
2. **Email** (required) - Valid email address for communication
3. **Phone** (required) - Contact phone number
4. **Address** (required) - Current residential address
5. **Date of Birth** (required) - Birth date in YYYY-MM-DD format
6. **Occupation** (required) - Current profession or job title

### Skills and Experience
1. **Skills** (optional) - Relevant skills (e.g., singing, acting, recitation)
2. **Experience** (optional) - Previous experience in cultural activities

### Motivation
1. **Motivation** (required) - Why they want to join Saimum Shilpigosthi

### Reference
1. **Reference** (optional) - Name of a person who can vouch for the applicant

## Validation Rules

- Name: Required, max 255 characters
- Email: Required, valid email format, max 255 characters
- Phone: Required, max 20 characters
- Address: Required
- Date of Birth: Required, valid date format
- Occupation: Required, max 255 characters
- Skills: Optional
- Experience: Optional
- Motivation: Required
- Reference: Optional, max 255 characters

## Submission Process

1. User fills out the form
2. Form data is validated on the server side
3. If validation passes:
   - A unique application ID is generated (format: APP-YEAR-RANDOM)
   - Application is saved to the database with "pending" status
   - User is redirected back with a success message containing the application ID
4. If validation fails:
   - User is redirected back with validation errors

## Application ID

The application ID is automatically generated in the format:
```
APP-YYYY-XXXXXX
```
Where:
- YYYY = Current year
- XXXXXX = Random 6-character uppercase string

## Database Storage

Applications are stored in the `applications` table with the following fields:
- id (auto-increment)
- name
- email
- phone
- address
- date_of_birth
- occupation
- skills (nullable)
- experience (nullable)
- motivation
- reference (nullable)
- application_id (unique)
- status (default: pending)
- created_at
- updated_at

## Status Values

Applications can have the following statuses:
1. **pending** - Application submitted, awaiting review
2. **reviewed** - Application has been reviewed
3. **interview** - Applicant selected for interview
4. **accepted** - Application accepted
5. **rejected** - Application rejected

## Status Labels

Each status has a Bengali label:
- pending: পেন্ডিং
- reviewed: পর্যালোচনা করা হয়েছে
- interview: সাক্ষাৎকার
- accepted: গৃহীত
- rejected: বাতিল

## Application Status Checker

Users can check their application status using:
- Application ID
- Email address

The status checker is available at `/application-status` route.

## Error Handling

- Validation errors are displayed to the user
- Database errors are logged
- Duplicate application IDs are handled by regenerating

## Security

- CSRF protection is implemented
- Input validation is performed
- Data is properly escaped when displayed
- No sensitive information is exposed in error messages

## Future Improvements

1. File upload for portfolio/resume
2. Email confirmation upon submission
3. SMS notification
4. Application editing capability
5. Multi-step form
6. CAPTCHA protection
7. Save draft functionality