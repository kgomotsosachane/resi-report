# ResiReport

A web-based reporting and tracking system that helps student residents and landlords log, assign and resolve maintenance issues.

## 1. Project Overview

| | |
|---|---|
| **Project name** | ResiReport |
| **Author** | Kgomotso Sachane |
| **Target users** | Student residents and landlords/caretakers |
| **Type** | Web application (HTML, CSS, JavaScript, PHP, MySQL) |
| **Status** |In progress |

## 2. Problem Statement

Students living in university residences have no proper way to report maintenance problems such as leaking taps, power faults, broken locks and Wi-Fi failures. Most use WhatsApp groups, where reports get buried under other messages, no one is clearly responsible, and there is no record of what was reported or fixed.

- **Residents** wait days or weeks with no updates, and often live with unsafe or uncomfortable conditions.
- **Landlords** miss or forget reports, cannot track what is pending, and cannot show what they have fixed.

## 3. Objectives

1. Give residents one clear place to report maintenance issues.
2. Let landlords see, assign and track every issue until it is resolved.
3. Keep a history so no report is lost and every action has an owner.

## 4. Scope

**In scope**
- Resident and landlord accounts
- Report an issue (category, description, photo, room number)
- Status tracking: Open → Assigned → In Progress → Resolved
- Landlord dashboard with filters
- Update history and notifications

## 5. Solution

**ResiReport** replaces WhatsApp reporting with one clear flow: **report, track, resolve.**

### How it works
1. A resident logs in and submits an issue with a category, description, photo and room number.
2. The issue appears on the landlord's dashboard with the status **Open**.
3. The landlord assigns it and updates the status: **Assigned → In Progress → Resolved**.
4. The resident is notified at each step and can confirm the fix.
5. Every update is saved in a history log.
