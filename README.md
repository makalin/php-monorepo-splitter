# PHP Monorepo Splitter

A powerful PHP tool for splitting monorepos into separate repositories with full Git history preservation and automated package management.

## Features

- 🚀 **Easy Configuration**: YAML-based configuration for simple setup
- 📦 **Package Splitting**: Split monorepos into individual packages
- 🔄 **Git History**: Preserve complete Git history for each split repository
- 🏷️ **Tag Management**: Automated version tagging and release management
- 🔧 **Composer Integration**: Automatic composer.json updates for split packages
- 🎯 **Dependency Management**: Include shared dependencies in split packages
- 🚫 **Exclusion Support**: Exclude specific files and directories
- 📊 **Validation**: Comprehensive configuration and structure validation
- 🧪 **Testing**: Full test suite with unit and integration tests
- 📝 **Logging**: Detailed logging for debugging and monitoring

## Installation

### Requirements

- PHP 8.1 or higher
- Git
- Composer

### Install via Composer

```bash
composer create-project php-monorepo-splitter/splitter my-splitter
cd my-splitter
composer install
```

### Global Installation

```bash
composer global require php-monorepo-splitter/splitter
```

## Quick Start

1. **Initialize Configuration**
   ```bash
   ./bin/monorepo-splitter config --init
   ```

2. **Configure Your Repositories**
   Edit `monorepo-splitter.yaml`:
   ```yaml
   global:
     source_path: "."
     output_path: "./splits"
     preserve_history: true
     include_gitignore: true
     backup_original: false

   repositories:
     my-package:
       name: "my-org/my-package"
       description: "My awesome package"
       remote_url: "https://github.com/my-org/my-package.git"
       paths:
         - "packages/my-package"
         - "packages/my-package-common"
       dependencies:
         - "packages/shared-utils"
       exclude:
         - "packages/other-package"
         - "docs"
       branch: "main"
       tag_prefix: "my-package-"
   ```

3. **Validate Configuration**
   ```bash
   ./bin/monorepo-splitter validate
   ```

4. **Split Repositories**
   ```bash
   # Split all repositories
   ./bin/monorepo-splitter split

   # Split specific repository
   ./bin/monorepo-splitter split my-package
   ```

5. **Push to Remotes**
   ```bash
   ./bin/monorepo-splitter push
   ```

## Configuration

### Global Settings

| Setting | Description | Default |
|---------|-------------|---------|
| `source_path` | Path to the monorepo source | `.` |
| `output_path` | Directory for split repositories | `./splits` |
| `preserve_history` | Preserve Git history | `true` |
| `include_gitignore` | Include .gitignore files | `true` |
| `backup_original` | Create backup of original | `false` |

### Repository Configuration

| Setting | Description | Required |
|---------|-------------|----------|
| `name` | Composer package name | Yes |
| `description` | Package description | No |
| `remote_url` | Git remote URL | No |
| `paths` | Array of paths to include | Yes |
| `dependencies` | Array of dependency paths | No |
| `exclude` | Array of paths to exclude | No |
| `branch` | Target branch name | No (default: main) |
| `tag_prefix` | Prefix for version tags | No |
| `keywords` | Composer keywords | No |

## Commands

### Split Command

Split repositories from the monorepo.

```bash
# Split all repositories
./bin/monorepo-splitter split

# Split specific repository
./bin/monorepo-splitter split my-package

# Dry run (show what would be done)
./bin/monorepo-splitter split --dry-run

# Verbose output
./bin/monorepo-splitter split --verbose

# Custom config file
./bin/monorepo-splitter split --config=my-config.yaml
```

### Push Command

Push split repositories to their remotes.

```bash
# Push all repositories
./bin/monorepo-splitter push

# Push specific repository
./bin/monorepo-splitter push my-package
```

### Tag Command

Create and push version tags.

```bash
# Create and push tag
./bin/monorepo-splitter tag my-package 1.0.0
```

### Config Command

Manage configuration files.

```bash
# Show current configuration
./bin/monorepo-splitter config --show

# Initialize default configuration
./bin/monorepo-splitter config --init
```

### Validate Command

Validate configuration and repository structure.

```bash
# Validate everything
./bin/monorepo-splitter validate

# Verbose validation
./bin/monorepo-splitter validate --verbose
```

## Examples

### Basic Monorepo Structure

```
my-monorepo/
├── packages/
│   ├── package-a/
│   │   ├── src/
│   │   ├── composer.json
│   │   └── README.md
│   ├── package-b/
│   │   ├── src/
│   │   ├── composer.json
│   │   └── README.md
│   └── shared/
│       ├── src/
│       └── composer.json
├── docs/
├── tests/
└── composer.json
```

### Configuration Example

```yaml
global:
  source_path: "."
  output_path: "./splits"
  preserve_history: true
  include_gitignore: true
  backup_original: false

repositories:
  package-a:
    name: "my-org/package-a"
    description: "Package A description"
    remote_url: "https://github.com/my-org/package-a.git"
    paths:
      - "packages/package-a"
    dependencies:
      - "packages/shared"
    exclude:
      - "packages/package-a/tests"
    branch: "main"
    tag_prefix: "package-a-"
    keywords: ["php", "library", "package-a"]

  package-b:
    name: "my-org/package-b"
    description: "Package B description"
    remote_url: "https://github.com/my-org/package-b.git"
    paths:
      - "packages/package-b"
    dependencies:
      - "packages/shared"
    branch: "main"
    tag_prefix: "package-b-"
```

## Development

### Running Tests

```bash
# Run all tests
composer test

# Run with coverage
composer test-coverage

# Run specific test suite
./vendor/bin/phpunit tests/Unit
./vendor/bin/phpunit tests/Integration
```

### Code Quality

```bash
# Check code style
composer cs-check

# Fix code style
composer cs-fix

# Run static analysis
composer stan

# Run all quality checks
composer quality
```

### Project Structure

```
src/
├── Config/           # Configuration management
├── Console/          # CLI commands
│   └── Commands/
├── FileOperations/   # File system operations
├── Git/             # Git operations
└── Splitter/        # Core splitting logic

tests/
├── Unit/            # Unit tests
└── Integration/     # Integration tests

bin/
└── monorepo-splitter  # Main executable

config/
└── monorepo-splitter.yaml  # Default configuration
```

## Contributing

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/amazing-feature`)
3. Commit your changes (`git commit -m 'Add amazing feature'`)
4. Push to the branch (`git push origin feature/amazing-feature`)
5. Open a Pull Request

### Development Setup

```bash
git clone https://github.com/your-username/php-monorepo-splitter.git
cd php-monorepo-splitter
composer install
composer quality  # Run all quality checks
```

## License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

## Support

- 📖 [Documentation](https://github.com/php-monorepo-splitter/splitter/wiki)
- 🐛 [Issue Tracker](https://github.com/php-monorepo-splitter/splitter/issues)
- 💬 [Discussions](https://github.com/php-monorepo-splitter/splitter/discussions)

## Changelog

### 1.0.0
- Initial release
- Basic monorepo splitting functionality
- Git history preservation
- Composer integration
- CLI interface
- Comprehensive test suite