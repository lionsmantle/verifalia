
# Verifalia API

This is an API library based on Saloon for interacting with Verifalia email validation.

API Documentation at:
https://verifalia.com/developers

## Coding conventions

This is a PHP project:

- Follow **PSR-12** coding standards
- Use camelCase for variables and methods
- Document all classes and methods with docblocks
- Project should be composer-based and use composer for autoloading
- Bin scripts should have filenames ending in .php and be run with php -f, not made into standalone executables.

## Saloon Options
- This is a standalone API. 
- Use rate limiting plugin. 

## Build Conventions

- Always check off work on plan checklists after it's completed
- Use git smartly to commit and merge to main at appropriate points
- Committed files should use portable paths and placeholders; never include secrets or machine-specific identifiers unless materially necessary

## Architecture Style

- **No overengineering** - favor simpler solutions over more complex ones.
- **Clean Architecture & Domain Driven Design** when useful, at a level suited to the application.
- Follow **SOLID Principles** and **DRY**

## Structure

- Application code, entities, domain code, etc goes in ./src
- API keys should be passed to constructor. The library should not read from env. 
- Unit tests in ./tests

### CLI Scripts
- Demo scripts go into bin/ – Treat these as client code. 
- Do not implement a “CLI class” that hides the client logic inside src/. Client code should show the logic of the client’s work flow. 
- Do not group everything into one massive CLI script. High level commands should be their own script. 
- CLI scripts should be .php files and run with php -f
- Test scripts should use apikey from config/config.php

## Testing

- Follow Pest best practices
- Test behavior, not implementation details
- Aim for high coverage (80%+) of domain logic
- Mirror source code structure in tests
- One test file per class/module being tested
