# Code Quality Tools Setup

This Laravel 12 application is configured with comprehensive code quality tools to maintain high standards.

## Tools Installed

- **PHP CodeSniffer (phpcs)** - Code style checking (PSR-12 standard)
- **PHP Code Beautifier and Fixer (phpcbf)** - Automatic code fixing
- **PHPStan with Larastan** - Static analysis for Laravel applications
- **PHP Mess Detector (phpmd)** - Code quality metrics
- **Laravel Pint** - Laravel's opinionated PHP code style fixer

## Available Composer Scripts

### Individual Tools
```bash
# Check code style violations
composer phpcs

# Automatically fix code style issues
composer phpcbf

# Run static analysis
composer phpstan

# Check code quality metrics
composer phpmd

# Run Laravel Pint code fixer
composer pint
```

### Combined Scripts
```bash
# Fix all auto-fixable issues
composer code-fix

# Run all quality checks
composer code-quality

# Run quality checks and tests (CI pipeline)
composer ci
```

## Configuration Files

- `phpcs.xml` - PHP CodeSniffer configuration (PSR-12 + custom rules)
- `phpstan.neon` - PHPStan configuration with Laravel support
- `phpmd.xml` - PHP Mess Detector rules
- `pint.json` - Laravel Pint configuration (uses default Laravel preset)

## Integration with VS Code

Install these extensions for better integration:

1. **PHP Intelephense** - PHP language server
2. **PHP CodeSniffer** - Real-time code style checking
3. **PHPStan** - Static analysis integration

## Pre-commit Hooks (Recommended)

Consider setting up pre-commit hooks to automatically run these tools:

```bash
# Install pre-commit (if using Git)
composer require --dev brianium/paratest

# Add to .git/hooks/pre-commit
#!/bin/sh
composer code-quality
if [ $? != 0 ]; then
    echo "Code quality checks failed. Please fix issues before committing."
    exit 1
fi
```

## CI/CD Integration

Use the `composer ci` command in your CI/CD pipeline to ensure code quality:

```yaml
# Example GitHub Actions step
- name: Run Code Quality Checks
  run: composer ci
```

## Notes

- PHPStan is configured at level 5 for a good balance of strictness and practicality
- Code style follows PSR-12 with Laravel-specific adjustments
- Memory limit for PHPStan is set to 512M to handle Laravel's complexity
- All tools are configured to work with Laravel's conventions and magic methods