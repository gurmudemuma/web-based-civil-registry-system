# Civil and Vital Event Registration System - Workflow Guide

This document provides a clear explanation of the workflow and functionalities of the Civil and Vital Event Registration System.

## System Overview

The Civil and Vital Event Registration System (CVRS) is designed to manage the registration of vital events including:

1. **Birth Registration**
2. **Death Registration**
3. **Marriage Registration**
4. **Divorce Registration**

The system supports three main user roles, each with specific responsibilities in the registration workflow:

1. **Town Admin**: Approves registrations and manages the system at the town level
2. **Kebele Admin**: Verifies registrations at the kebele (neighborhood) level
3. **Resident**: Submits registration applications and requests certificates

## Registration Workflow

### 1. Birth Registration Workflow

```
Resident                  Kebele Admin               Town Admin
   |                           |                         |
   |-- Submit Application ---->|                         |
   |                           |-- Verify Application -->|
   |                           |                         |-- Approve/Reject --|
   |<------------------------- Notification -------------|                    |
   |                                                                          |
   |-- Request Certificate (if approved) ---------------------------------->  |
   |<------------------------- Issue Certificate ---------------------------|
```

#### Step-by-Step Process:

1. **Resident** submits a birth registration application with:
   - Child's information (name, date of birth, place of birth, etc.)
   - Father's information (if available)
   - Mother's information (if available)

2. **Kebele Admin** verifies the application:
   - Checks the accuracy of the information
   - May request additional documentation
   - Changes status from "Pending" to "Verified"

3. **Town Admin** reviews the verified application:
   - Approves or rejects the application
   - Changes status from "Verified" to "Approved" or "Rejected"
   - Provides reason if rejected

4. **Resident** receives notification of approval/rejection:
   - If approved, can request a birth certificate
   - If rejected, can correct information and resubmit

5. **Town Admin** issues the birth certificate upon request

### 2. Death Registration Workflow

```
Resident                  Kebele Admin               Town Admin
   |                           |                         |
   |-- Submit Application ---->|                         |
   |                           |-- Verify Application -->|
   |                           |                         |-- Approve/Reject --|
   |<------------------------- Notification -------------|                    |
   |                                                                          |
   |-- Request Certificate (if approved) ---------------------------------->  |
   |<------------------------- Issue Certificate ---------------------------|
```

#### Step-by-Step Process:

1. **Resident** submits a death registration application with:
   - Deceased person's information
   - Date and place of death
   - Cause of death (if known)

2. **Kebele Admin** verifies the application:
   - Checks the accuracy of the information
   - May request additional documentation
   - Changes status from "Pending" to "Verified"

3. **Town Admin** reviews the verified application:
   - Approves or rejects the application
   - Changes status from "Verified" to "Approved" or "Rejected"
   - Provides reason if rejected

4. **Resident** receives notification of approval/rejection:
   - If approved, can request a death certificate
   - If rejected, can correct information and resubmit

5. **Town Admin** issues the death certificate upon request

### 3. Marriage Registration Workflow

```
Resident                  Kebele Admin               Town Admin
   |                           |                         |
   |-- Submit Application ---->|                         |
   |                           |-- Verify Application -->|
   |                           |                         |-- Approve/Reject --|
   |<------------------------- Notification -------------|                    |
   |                                                                          |
   |-- Request Certificate (if approved) ---------------------------------->  |
   |<------------------------- Issue Certificate ---------------------------|
```

#### Step-by-Step Process:

1. **Resident** submits a marriage registration application with:
   - Husband's information
   - Wife's information
   - Date and place of marriage
   - Marriage type

2. **Kebele Admin** verifies the application:
   - Checks the accuracy of the information
   - May request additional documentation
   - Changes status from "Pending" to "Verified"

3. **Town Admin** reviews the verified application:
   - Approves or rejects the application
   - Changes status from "Verified" to "Approved" or "Rejected"
   - Provides reason if rejected

4. **Resident** receives notification of approval/rejection:
   - If approved, can request a marriage certificate
   - If rejected, can correct information and resubmit

5. **Town Admin** issues the marriage certificate upon request

### 4. Divorce Registration Workflow

```
Resident                  Kebele Admin               Town Admin
   |                           |                         |
   |-- Submit Application ---->|                         |
   |                           |-- Verify Application -->|
   |                           |                         |-- Approve/Reject --|
   |<------------------------- Notification -------------|                    |
   |                                                                          |
   |-- Request Certificate (if approved) ---------------------------------->  |
   |<------------------------- Issue Certificate ---------------------------|
```

#### Step-by-Step Process:

1. **Resident** submits a divorce registration application with:
   - Husband's information
   - Wife's information
   - Date and place of divorce
   - Reason for divorce
   - Reference to marriage registration (if available)

2. **Kebele Admin** verifies the application:
   - Checks the accuracy of the information
   - May request additional documentation
   - Changes status from "Pending" to "Verified"

3. **Town Admin** reviews the verified application:
   - Approves or rejects the application
   - Changes status from "Verified" to "Approved" or "Rejected"
   - Provides reason if rejected

4. **Resident** receives notification of approval/rejection:
   - If approved, can request a divorce certificate
   - If rejected, can correct information and resubmit

5. **Town Admin** issues the divorce certificate upon request

## Role-Specific Responsibilities

### Town Admin Responsibilities

1. **Registration Management**:
   - Review verified registrations
   - Approve or reject registrations
   - Provide reasons for rejection

2. **Certificate Management**:
   - Issue certificates for approved registrations
   - Revoke certificates if necessary

3. **User Management**:
   - Create and manage Kebele Admin accounts
   - Assign Kebele Admins to specific kebeles

4. **Reporting**:
   - Generate reports on vital events in the town
   - Monitor registration statistics

### Kebele Admin Responsibilities

1. **Registration Verification**:
   - Review submitted registrations
   - Verify the accuracy of information
   - Request additional documentation if needed

2. **Resident Support**:
   - Assist residents with registration applications
   - Provide information on required documentation

3. **Certificate Requests**:
   - Process certificate requests
   - Forward verified requests to Town Admin

4. **Local Reporting**:
   - Generate reports on vital events in the kebele
   - Track pending verifications

### Resident Responsibilities

1. **Registration Submission**:
   - Submit registration applications
   - Provide accurate information
   - Submit required documentation

2. **Certificate Requests**:
   - Request certificates for approved registrations
   - Pay any applicable fees

3. **Profile Management**:
   - Maintain personal profile information
   - Update contact details

## Registration Status Definitions

1. **Pending**: Initial status when a registration is submitted by a resident
2. **Verified**: Status after a Kebele Admin has verified the registration
3. **Approved**: Status after a Town Admin has approved the registration
4. **Rejected**: Status if a Town Admin rejects the registration

## Certificate Status Definitions

1. **Issued**: Certificate has been issued and is valid
2. **Revoked**: Certificate has been revoked and is no longer valid
3. **Expired**: Certificate has expired (if applicable)

## System Access

- **Town Admin**: Access to town-level data and functionality
- **Kebele Admin**: Access to kebele-level data and functionality
- **Resident**: Access to personal data and functionality

## Important Notes

1. All registrations must be verified by a Kebele Admin before being reviewed by a Town Admin
2. Certificates can only be issued for approved registrations
3. Residents can only view and manage their own registrations
4. Kebele Admins can only view and verify registrations in their assigned kebele
5. Town Admins can view and manage all registrations in their town

This workflow ensures a proper chain of verification and approval for all vital event registrations, maintaining data integrity and proper oversight.
