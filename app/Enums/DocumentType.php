<?php

namespace App\Enums;

/**
 * The document kinds CLAUDE.md #36 names explicitly: PAN, Aadhaar,
 * Passport, Driving License, and customer photographs. "Other" covers
 * anything else (income proof, bank statements, ...) without inventing a
 * new case for every possible document a branch might collect.
 */
enum DocumentType: string
{
    case Pan = 'pan';
    case Aadhaar = 'aadhaar';
    case Passport = 'passport';
    case DrivingLicense = 'driving_license';
    case Photograph = 'photograph';
    case Other = 'other';
}
