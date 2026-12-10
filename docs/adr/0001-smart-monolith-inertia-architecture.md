# ADR 0001: Laravel Inertia Monolith

Status: Accepted

## Decision

Use Laravel 12 monolith with Inertia React TypeScript, MySQL in Laragon, and SMART calculation in a PHP service.

## Context

Project needs public applicant registration, authenticated selector dashboard, transparent calculation, CRUD, print, and CSV export. One codebase avoids REST/CORS/token overhead while retaining React UI.

## Consequences

Positive: session auth and validation stay native Laravel; SMART rules remain testable server-side; Inertia shares typed page data without separate API.

Tradeoff: frontend and backend deploy together. Static SMART parameters require code changes when business rules change.
