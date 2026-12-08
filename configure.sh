#!/usr/bin/env bash

set -o pipefail

ROOT=$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)
SCRIPT=configure.sh
SHIM=configure.php

LANGUAGES=(php rust go)
FEATURES=(config routes views translations commands migrations facade assets boost_skill)
TOOLS=(dependabot issue_template changelog funding security_policy)
FIELDS=(author_name author_email package_name package_name_human package_description vendor_namespace class_name)

MODIFIED=()
REMOVED=()
MANUAL_STEPS=()
TOOL_STEPS=()
ERRORS=()
SELECTED_LANGUAGES=()
SELECTED_FEATURES=()
SELECTED_TOOLS=()
CONFIGURED=0
GITHUB_MODE=skip
GITHUB_VISIBILITY=private
GH_CHECKED=0
GH_AUTHENTICATED=0
GH_USERNAME=
INSTALLER_DIR=
NO_INTERACTION=0
SHOW_HELP=0

label() {
    case $1 in
        php) echo 'PHP' ;;
        rust) echo 'Rust' ;;
        go) echo 'Go' ;;
        config) echo 'Configuration file' ;;
        routes) echo 'Routes' ;;
        views) echo 'Views' ;;
        translations) echo 'Translations' ;;
        commands) echo 'Commands' ;;
        migrations) echo 'Migrations' ;;
        facade) echo 'Facade' ;;
        assets) echo 'Assets' ;;
        boost_skill) echo 'Boost Skill' ;;
        dependabot) echo 'Dependabot' ;;
        issue_template) echo 'Issue Template' ;;
        changelog) echo 'Changelog' ;;
        funding) echo 'Funding' ;;
        security_policy) echo 'Security Policy' ;;
        author_name) echo 'Author name' ;;
        author_email) echo 'Author email' ;;
        package_name) echo 'Package name' ;;
        package_name_human) echo 'Package display name' ;;
        package_description) echo 'Package description' ;;
        vendor_namespace) echo 'Vendor namespace' ;;
        class_name) echo 'Main class name' ;;
    esac
}

description() {
    case $1 in
        php) echo 'Laravel package in src/php, installed with Composer' ;;
        rust) echo 'Laravel Rust crate in src/rust' ;;
        go) echo 'Laravel Go module in src/go' ;;
        boost_skill) echo 'Bundled AI skill for Laravel Boost' ;;
        dependabot) echo 'Automated dependency update pull requests' ;;
        changelog) echo 'Automated changelog generation via GitHub releases' ;;
        author_name) echo 'Used in composer.json credits and README attribution.' ;;
        author_email) echo 'Used in composer.json package author metadata.' ;;
        package_name) echo 'Used in composer.json and as the package name in Packagist.' ;;
        package_name_human) echo 'Used as the readable package name in README.' ;;
        package_description) echo 'Used in composer.json and README intro copy.' ;;
        vendor_namespace) echo 'Used as the top-level PHP namespace, for example VendorName\PackageName.' ;;
        class_name) echo 'Used for the main class, service provider, facade, and command class names.' ;;
    esac
}

option_name() {
    echo "${1//_/-}"
}

contains() {
    local needle=$1 item
    shift

    for item in "$@"; do
        [ "$item" = "$needle" ] && return 0
    done

    return 1
}

slug() {
    perl -e '$_ = shift; s/[^A-Za-z0-9]+/-/g; $_ = lc; s/^-+|-+$//g; print' -- "$1"
}

studly() {
    perl -e '$_ = shift; tr/-_/  /; s/(^|\s)([a-z])/$1\U$2/g; s/ //g; print' -- "$1"
}

headline() {
    perl -e '$_ = shift; tr/-_/  /; s/(^|\s)([a-z])/$1\U$2/g; print' -- "$1"
}

snake() {
    local value
    value=$(slug "$1")
    echo "${value//-/_}"
}

upper() {
    echo "$1" | tr '[:lower:]' '[:upper:]'
}

json_string() {
    local value=$1
    value=${value//\\/\\\\}
    value=${value//\"/\\\"}
    value=${value//$'\n'/\\n}
    value=${value//$'\r'/\\r}
    value=${value//$'\t'/\\t}
    printf '"%s"' "$value"
}

json_array() {
    local first=1 item
    printf '['

    for item in "$@"; do
        [ $first -eq 1 ] || printf ','
        json_string "$item"
        first=0
    done

    printf ']'
}

paths_where() {
    local exists=$1 path
    shift

    for path in "$@"; do
        if [ -e "$ROOT/$path" ] || [ -L "$ROOT/$path" ]; then
            [ "$exists" = 1 ] && echo "$path"
        else
            [ "$exists" = 0 ] && echo "$path"
        fi
    done

    return 0
}

json_lines() {
    local items=() line

    while IFS= read -r line; do
        items+=("$line")
    done

    json_array ${items[@]+"${items[@]}"}
}

write_json() {
    local success=$1
    printf '{"success":%s,"errors":' "$success"
    json_array ${ERRORS[@]+"${ERRORS[@]}"}
    printf ',"summary":'

    if [ $CONFIGURED -eq 0 ]; then
        printf '[]'
    else
        local field first=1
        printf '{"metadata":{'

        for field in "${FIELDS[@]}"; do
            [ $first -eq 1 ] || printf ','
            printf '"%s":' "$field"
            json_string "$(meta "$field")"
            first=0
        done

        printf '},"selected_languages":'
        json_array ${SELECTED_LANGUAGES[@]+"${SELECTED_LANGUAGES[@]}"}
        printf ',"selected_features":'
        json_array ${SELECTED_FEATURES[@]+"${SELECTED_FEATURES[@]}"}
        printf ',"selected_tools":'
        json_array ${SELECTED_TOOLS[@]+"${SELECTED_TOOLS[@]}"}
        printf ',"removed_paths":'
        paths_where 0 ${REMOVED[@]+"${REMOVED[@]}"} | LC_ALL=C sort -u | json_lines
        printf ',"modified_files":'
        paths_where 1 ${MODIFIED[@]+"${MODIFIED[@]}"} | LC_ALL=C sort -u | json_lines
        printf ',"manual_steps":'
        json_array ${TOOL_STEPS[@]+"${TOOL_STEPS[@]}"} ${MANUAL_STEPS[@]+"${MANUAL_STEPS[@]}"}
        printf '}'
    fi

    printf '}\n'
}

command_exists() {
    command -v "$1" > /dev/null 2>&1
}

gh_is_authenticated() {
    if [ $GH_CHECKED -eq 0 ]; then
        GH_CHECKED=1
        command_exists gh && gh auth status > /dev/null 2>&1 && GH_AUTHENTICATED=1
    fi

    [ $GH_AUTHENTICATED -eq 1 ]
}

gh_username() {
    if [ -z "$GH_USERNAME" ] && gh_is_authenticated; then
        GH_USERNAME=$(gh api user --jq .login 2> /dev/null)
    fi

    echo "$GH_USERNAME"
}

gh_repo_exists() {
    gh_is_authenticated && gh repo view "$1" --json name > /dev/null 2>&1
}

# Paths

abs_path() {
    case $1 in
        "$ROOT"/*) echo "$1" ;;
        *) echo "$ROOT/$1" ;;
    esac
}

rel_path() {
    local path=${1#"$ROOT"/}
    echo "${path#./}"
}

track_modified() {
    MODIFIED+=("$(rel_path "$1")")
}

track_removed() {
    REMOVED+=("$(rel_path "$1")")
}

remove_path() {
    local path
    path=$(abs_path "$1")

    if [ -e "$path" ] || [ -L "$path" ]; then
        rm -rf "$path"
        track_removed "$1"
    fi
}

rename_path() {
    local source destination
    source=$(abs_path "$1")
    destination=$(abs_path "$2")

    if [ ! -e "$source" ] || [ "$source" = "$destination" ]; then
        return
    fi

    mkdir -p "$(dirname "$destination")"
    mv "$source" "$destination"
    track_removed "$1"
    track_modified "$2"
}

move_path() {
    local source=$1 destination=$2 item

    if [ ! -d "$source" ] || [ ! -d "$destination" ]; then
        mv "$source" "$destination"
        return
    fi

    for item in "$source"/* "$source"/.[!.]*; do
        [ -e "$item" ] || [ -L "$item" ] || continue
        move_path "$item" "$destination/$(basename "$item")"
    done

    rmdir "$source"
}

link_or_copy_path() {
    local source="$ROOT/$1" destination="$ROOT/$2"

    [ -e "$source" ] || return
    remove_path "$2"
    mkdir -p "$(dirname "$destination")"

    if ! (cd "$(dirname "$destination")" && ln -s "$1" "$(basename "$destination")" 2> /dev/null); then
        cp -R "$source" "$destination"
    fi

    track_modified "$2"
}

text_files() {
    local dir=$1

    find "$dir" \
        \( -path "$dir/.git" -o -path "$dir/vendor" -o -path "$dir/node_modules" -o -path "$dir/workbench" \
        -o -path "$dir/.phpunit.cache" -o -path "$dir/bootstrap/cache" -o -path "$dir/target" \) -prune \
        -o -type f ! -path "$dir/Cargo.lock" ! -path "$dir/go.sum" ! -path "$dir/$SCRIPT" ! -path "$dir/$SHIM" -print0
}

# Text edits

edit_file() {
    local path temporary
    path=$(abs_path "$1")

    [ -f "$path" ] || return 0

    temporary=$(mktemp)

    if ! perl -0777 -pe "$2" "$path" > "$temporary"; then
        rm -f "$temporary"
        return 1
    fi

    if cmp -s "$path" "$temporary"; then
        rm -f "$temporary"
    else
        cat "$temporary" > "$path"
        rm -f "$temporary"
        track_modified "$1"
    fi
}

CHISEL_STYLES='([q~\{?\/\*~, q~\*\/\}?~], [q~<!--~, q~-->~], [q~\{\{--~, q~--\}\}~])'

chisel_tag() {
    case $1 in
        chisel-*) echo "$1" ;;
        *) echo "chisel-$1" ;;
    esac
}

remove_section() {
    export CHISEL_TAG
    CHISEL_TAG=$(chisel_tag "$2")
    edit_file "$1" '
        my $tag = quotemeta $ENV{CHISEL_TAG};
        for my $style '"$CHISEL_STYLES"' {
            my ($open, $close) = @$style;
            my $start = $open . q{\s*@} . $tag . q{\s*} . $close;
            my $end = $open . q{\s*@end-} . $tag . q{\s*} . $close;
            s/^\h*$start\h*(?:\r\n|\n|\r).*?^\h*$end\h*(?:\r\n|\n|\r|$)//msg;
            s/$start.*?$end\h*//sg;
        }'
}

remove_section_markers() {
    export CHISEL_TAG
    CHISEL_TAG=$(chisel_tag "$2")
    edit_file "$1" '
        my $tag = quotemeta $ENV{CHISEL_TAG};
        for my $style '"$CHISEL_STYLES"' {
            my ($open, $close) = @$style;
            my $start = $open . q{\s*@} . $tag . q{\s*} . $close;
            my $end = $open . q{\s*@end-} . $tag . q{\s*} . $close;
            s/^\h*$start\h*(?:\r\n|\n|\r)?//mg;
            s/^\h*$end\h*(?:\r\n|\n|\r)?//mg;
            s/$start//g;
            s/$end//g;
        }'
}

remove_lines_containing() {
    local file=$1
    shift
    export NEEDLES
    NEEDLES=$(printf '%s\037' "$@")
    edit_file "$file" '
        my @needles = grep { length } split /\037/, $ENV{NEEDLES};
        $_ = join "\n", grep { my $line = $_; ! grep { index($line, $_) >= 0 } @needles } split /\n/, $_, -1;'
}

remove_markdown_section() {
    export HEADING=$2
    edit_file "$1" 'my $heading = quotemeta $ENV{HEADING}; s/\n##+ $heading\n.*?(?=\n##+ |\z)//sg;'
}

replace_text() {
    local file=$1
    shift
    export PAIRS
    PAIRS=$(printf '%s\037' "$@")
    edit_file "$file" '
        my @pairs = split /\037/, $ENV{PAIRS}, -1;
        while (@pairs > 1) { my ($from, $to) = splice @pairs, 0, 2; s/\Q$from\E/$to/g; }'
}

remove_dependabot_ecosystem() {
    export ECOSYSTEM=$1
    edit_file .github/dependabot.yml '
        my $ecosystem = quotemeta $ENV{ECOSYSTEM};
        s/\n  - package-ecosystem: "$ecosystem".*?(?=\n\n  - package-ecosystem|\s*\z)//sg;'
}

# Metadata

meta() {
    local name="META_$1"
    echo "${!name}"
}

set_meta() {
    printf -v "META_$1" '%s' "$2"
}

option_value() {
    local name="OPTION_$1"
    echo "${!name}"
}

option_given() {
    local name="OPTION_SET_$1"
    [ "${!name}" = 1 ]
}

vendor_slug() {
    local name
    name=$(meta package_name)
    echo "${name%%/*}"
}

package_slug() {
    local name
    name=$(meta package_name)
    echo "${name#*/}"
}

default_value() {
    local value directory

    case $1 in
        author_name)
            value=$(option_value author_name)
            option_given author_name || value=$(git -C "$ROOT" config user.name 2> /dev/null)
            echo "${value:-Vendor Name}"
            ;;
        author_email)
            value=$(option_value author_email)
            option_given author_email || value=$(git -C "$ROOT" config user.email 2> /dev/null)
            echo "${value:-author@example.com}"
            ;;
        package_name)
            if option_given package_name; then
                option_value package_name
                return
            fi

            value=$(gh_username)
            value=$(slug "${value:-$(meta author_name)}")
            directory=$(basename "$ROOT")
            [ "$directory" = package-skeleton ] && directory=my-package
            echo "${value:-vendor-name}/$(slug "$directory")"
            ;;
        package_name_human)
            value=$(option_value package_name_human)

            if [ -n "$value" ]; then
                echo "$value"
            else
                value=$(package_slug)
                headline "${value//-/ }"
            fi
            ;;
        package_description)
            option_value package_description
            ;;
        vendor_namespace | class_name)
            if option_given "$1"; then
                option_value "$1"
            else
                studly "$(slug "$(meta package_name_human)")"
            fi
            ;;
    esac
}

validate() {
    case $1 in
        author_email)
            [[ $2 =~ ^[^@[:space:]]+@[^@[:space:]]+\.[^@[:space:]]+$ ]] || echo 'Must be a valid email address.'
            ;;
        package_name)
            [[ $2 =~ ^[a-z0-9]([_.-]?[a-z0-9]+)*/[a-z0-9](([_.]|-{1,2})?[a-z0-9]+)*$ ]] || echo 'Package name must be in the format vendor/package.'
            ;;
        vendor_namespace)
            [[ $2 =~ ^[A-Z_a-z][A-Z_a-z0-9]*$ ]] || echo 'Vendor namespace must be a valid PHP namespace.'
            ;;
        class_name)
            [[ $2 =~ ^[A-Z_a-z][A-Z_a-z0-9]*$ ]] || echo 'Class name must be a valid PHP class name.'
            ;;
    esac
}

use_defaults() {
    local field value error

    for field in "${FIELDS[@]}"; do
        value=$(default_value "$field")
        error=$(validate "$field" "$value")

        if [ -n "$error" ]; then
            ERRORS+=("$(label "$field"): $error")

            # Later defaults derive from the package name; stop before they use an invalid one.
            [ "$field" = package_name ] && break
            continue
        fi

        set_meta "$field" "$value"
    done
}

go_package_name() {
    local name
    name=$(package_slug | tr '[:upper:]' '[:lower:]' | tr -cd 'a-z0-9')

    # A Go package name cannot start with a digit, be a keyword, or shadow a package its files import.
    case $name in
        [a-z]*) ;;
        *) name="pkg$name" ;;
    esac

    case $name in
        break | case | chan | const | continue | default | defer | else | fallthrough | for | func | go | goto | if | \
            import | interface | map | package | range | return | select | struct | switch | type | var | \
            config | console | context | db | embed | fs | laravel | laraveltest | migrations | resources | routing | \
            sqlite | strings | testing | view | views)
            name="pkg$name"
            ;;
    esac

    echo "$name"
}

rust_crate_name() {
    local name
    name=$(slug "$(vendor_slug)-$(package_slug)")

    # crates.io requires a crate name to start with a letter.
    case $name in
        [a-z]*) echo "$name" ;;
        *) echo "pkg-$name" ;;
    esac
}

provider_path() {
    echo "src/php/src/$(meta class_name)ServiceProvider.php"
}

marked_files() {
    local go
    go=$(go_package_name)

    printf '%s\n' \
        "$(provider_path)" \
        src/php/tests/Feature/ExampleTest.php \
        src/php/README.md \
        src/rust/src/lib.rs \
        src/rust/src/provider.rs \
        src/rust/tests/package.rs \
        src/rust/README.md \
        "src/go/$go.go" \
        "src/go/${go}_test.go" \
        src/go/helpers_test.go \
        src/go/README.md \
        spec/SPEC.md \
        AGENTS.md \
        .agents/skills/package-php/SKILL.md \
        .agents/skills/package-php/references/testing.md \
        .agents/skills/package-release/SKILL.md
}

remove_marked_sections() {
    local file

    while IFS= read -r file; do
        remove_section "$file" "$1"
    done < <(marked_files)
}

remove_marked_markers() {
    local file

    while IFS= read -r file; do
        remove_section_markers "$file" "$1"
    done < <(marked_files)
}

remove_paths() {
    local path

    for path in "$@"; do
        remove_path "$path"
    done
}

# Languages, features, and tools

remove_language() {
    local readme=README.md agents=AGENTS.md workflow=.github/workflows/php.yml
    local contributing=.github/CONTRIBUTING.md release=.agents/skills/package-release/SKILL.md

    case $1 in
        php)
            remove_paths src/php composer.json composer.lock testbench.yaml workbench resources/boost lang \
                database/migrations/php resources/views/php .github/workflows/php.yml \
                .agents/skills/package-php .agents/skills/package-scaffold \
                .agents/skills/package-generate-skill
            remove_dependabot_ecosystem composer
            remove_markdown_section "$agents" 'PHP Package'
            remove_lines_containing "$agents" package-php package-scaffold package-generate-skill
            remove_lines_containing "$readme" src/php
            remove_lines_containing "$contributing" '- PHP:'
            remove_markdown_section "$release" PHP
            remove_lines_containing "$release" '- `composer.json`'
            remove_lines_containing .gitattributes export-ignore
            remove_lines_containing .gitignore '# PHP' /build /coverage/ phpunit composer.lock
            [ -d "$ROOT/vendor" ] && MANUAL_STEPS+=('Delete `vendor/`: it only held Composer packages for the PHP package.')
            ;;
        rust)
            remove_paths src/rust Cargo.toml Cargo.lock target database/migrations/rust resources/views/rust \
                .github/workflows/rust.yml .agents/skills/package-rust
            remove_dependabot_ecosystem cargo
            remove_markdown_section "$agents" 'Rust Package'
            remove_lines_containing "$agents" package-rust
            remove_lines_containing "$readme" src/rust
            remove_lines_containing "$contributing" '- Rust:'
            remove_markdown_section "$release" Rust
            remove_lines_containing "$release" Cargo.toml
            replace_text "$release" ', setting the crate version' ''
            remove_lines_containing "$workflow" rust Cargo
            remove_lines_containing .gitignore '# Rust' /target /Cargo.lock
            remove_lines_containing .gitattributes rust Cargo
            ;;
        go)
            remove_paths src/go go.mod go.sum go.work database/migrations/go resources/views/go public.go \
                .github/workflows/go.yml .agents/skills/package-go
            remove_dependabot_ecosystem gomod
            remove_markdown_section "$agents" 'Go Package'
            remove_lines_containing "$agents" package-go
            remove_lines_containing "$readme" src/go
            remove_lines_containing "$contributing" '- Go:'
            remove_markdown_section "$release" Go
            remove_lines_containing "$release" '- `go.mod`'
            remove_lines_containing "$workflow" /go go.mod go.sum go.work go.yml public.go
            remove_lines_containing .gitattributes /go public.go
            remove_lines_containing .gitignore '# Go' '*.test' /coverage.out
            ;;
    esac
}

remove_feature() {
    local phpstan=src/php/phpstan.neon.dist workflows=(.github/workflows/php.yml .github/workflows/rust.yml .github/workflows/go.yml)
    local file

    remove_marked_sections "$1"

    case $1 in
        config)
            remove_paths src/php/config src/rust/src/config.rs
            remove_lines_containing "$phpstan" '        - config' configDirectories src/php/config
            ;;
        routes)
            remove_paths src/php/routes src/rust/src/routes src/go/routes.go
            remove_lines_containing "$phpstan" '        - routes'
            ;;
        views)
            remove_paths resources/views src/go/views.go
            remove_lines_containing Cargo.toml '"/resources/views/rust/**",' '"minijinja",'
            remove_lines_containing .gitattributes resources/views

            for file in "${workflows[@]}"; do
                remove_lines_containing "$file" resources/views
            done
            ;;
        translations)
            remove_path lang
            ;;
        commands)
            remove_paths src/php/src/Console/Commands src/rust/src/console src/go/command.go
            ;;
        migrations)
            remove_paths database src/rust/build.rs src/go/migrations.go
            remove_lines_containing Cargo.toml 'build = ' '"/database/migrations/rust/**",' '"database",' '"database-sqlite",'
            remove_lines_containing "$phpstan" '        - ../../database'
            remove_lines_containing .gitattributes database/migrations
            remove_lines_containing .github/workflows/rust.yml 'Migration Formatter' 'database/migrations/rust/*.rs'
            remove_lines_containing .agents/skills/package-rust/SKILL.md 'database/migrations/rust/*.rs' 'so migrations are checked'
            squeeze_blank_lines .agents/skills/package-rust/SKILL.md
            squeeze_blank_lines .github/workflows/rust.yml
            replace_text AGENTS.md ' && rustfmt --check --edition 2024 --config-path src/rust/rustfmt.toml database/migrations/rust/*.rs' ''

            # Without the database feature, the crate builds on its own without a driver.
            for file in AGENTS.md .github/workflows/rust.yml .agents/skills/package-rust/SKILL.md .agents/skills/package-release/SKILL.md; do
                replace_text "$file" ' --features laravel-rust/database-sqlite' ''
            done

            for file in "${workflows[@]}"; do
                remove_lines_containing "$file" database/migrations
            done
            ;;
        facade)
            remove_path src/php/src/Facades
            ;;
        assets)
            remove_paths public public.go src/go/assets.go
            remove_lines_containing Cargo.toml '"/public/**",'
            remove_lines_containing .gitattributes public.go

            for file in "${workflows[@]}"; do
                remove_lines_containing "$file" "'public"
            done
            ;;
        boost_skill)
            remove_paths resources/boost/skills .agents/skills/package-generate-skill
            remove_lines_containing AGENTS.md package-generate-skill
            ;;
    esac
}

tool_steps() {
    case $1 in
        dependabot)
            TOOL_STEPS+=('Review Dependabot pull requests before merging. This package does not include an automatic merge workflow.')
            ;;
        changelog)
            [ "$2" = skip-labels ] || TOOL_STEPS+=('Create the release-note labels: `breaking`, `enhancement`, `bug`, `documentation`, `dependencies`, `maintenance`, `skip-changelog`, and `duplicate`.')
            TOOL_STEPS+=('Review branch protection for `main` — changelog automation requires GitHub Actions to commit `CHANGELOG.md` after a release.')
            ;;
    esac
}

remove_tool() {
    case $1 in
        dependabot)
            remove_path .github/dependabot.yml
            remove_lines_containing README.md Dependabot
            ;;
        issue_template)
            remove_path .github/ISSUE_TEMPLATE
            ;;
        changelog)
            remove_path CHANGELOG.md
            remove_path .github/workflows/update-changelog.yml
            remove_path .github/release.yml
            remove_markdown_section README.md 'Changelog'
            remove_lines_containing README.md changelog CHANGELOG
            ;;
        funding)
            remove_path .github/FUNDING.yml
            ;;
        security_policy)
            remove_path .github/SECURITY.md
            remove_markdown_section README.md 'Security Vulnerabilities'
            ;;
    esac
}

add_tool() {
    local label labelled=1

    case $1 in
        changelog)
            if gh_repo_exists "$(meta package_name)"; then
                for label in breaking enhancement bug documentation dependencies maintenance skip-changelog duplicate; do
                    (cd "$ROOT" && gh label create "$label" --force --repo "$(meta package_name)" > /dev/null 2>&1) || labelled=0
                done
            else
                labelled=0
            fi

            if [ $labelled -eq 1 ]; then
                tool_steps changelog skip-labels
            else
                tool_steps changelog
            fi
            ;;
        *)
            tool_steps "$1"
            ;;
    esac
}

# Configuration steps

replace_package_readme() {
    [ -f "$ROOT/README_PACKAGE.md" ] || return
    remove_path README.md
    rename_path README_PACKAGE.md README.md
}

replace_package_agents_markdown() {
    [ -f "$ROOT/AGENTS_PACKAGE.md" ] || return
    remove_path AGENTS.md
    rename_path AGENTS_PACKAGE.md AGENTS.md
}

replacements() {
    local vendor package namespace class crate
    vendor=$(vendor_slug)
    package=$(package_slug)
    namespace=$(meta vendor_namespace)
    class=$(meta class_name)
    crate=$(rust_crate_name)

    printf '%s\0' \
        vendor-name-skeleton "$crate" \
        vendor_name_skeleton "${crate//-/_}" \
        SKELETON "$(upper "$(snake "$package")")" \
        :author_name "$(meta author_name)" \
        :author_email "$(meta author_email)" \
        :author_username "$vendor" \
        :vendor_name "$(headline "$vendor")" \
        :vendor_slug "$vendor" \
        :vendor_namespace "$namespace" \
        :package_name "$(meta package_name_human)" \
        :package_slug "$package" \
        :package_description "$(meta package_description)" \
        :class_name "$class" \
        vendor-name/skeleton "$vendor/$package" \
        vendor-name "$vendor" \
        'Author Name' "$(meta author_name)" \
        author@example.com "$(meta author_email)" \
        'VendorName\Skeleton' "$namespace\\$class" \
        VendorName "$namespace" \
        SkeletonServiceProvider "${class}ServiceProvider" \
        SkeletonCommand "${class}Command" \
        Skeleton "$class" \
        skeleton_placeholder "$(snake "$package")_placeholder" \
        skeleton "$package"
}

replace_placeholders() {
    local pairs file
    pairs=$(mktemp)
    replacements > "$pairs"

    while IFS= read -r file; do
        track_modified "$file"
    done < <(text_files "$ROOT" | GO_PACKAGE=$(go_package_name) perl -e '
        my ($pairs, $root) = @ARGV;
        open my $handle, "<", $pairs or die;
        my @pairs = do { local $/ = "\0"; map { chomp; $_ } <$handle> };
        close $handle;
        my (@keys, %values);
        while (@pairs > 1) { my ($key, $value) = splice @pairs, 0, 2; push @keys, $key; $values{$key} = $value; }
        my $pattern = join "|", map { quotemeta } @keys;
        my @files = do { local $/ = "\0"; map { chomp; $_ } <STDIN> };

        for my $file (@files) {
            open my $in, "<:raw", $file or next;
            my $contents = do { local $/; <$in> } // "";
            close $in;
            next if index(substr($contents, 0, 1024), "\0") >= 0;

            my $relative = substr($file, length($root) + 1);
            my $updated = $contents;

            if ($relative =~ m{^(?:public\.go$|src/go/|database/migrations/go/|resources/views/go/|\.agents/skills/package-go/)}) {
                # Go identifiers cannot contain dashes, so the package name gets its own form.
                $updated =~ s/(?<=ackage )skeleton|\bskeleton(?=\.[A-Z]| "|_test\b|\.go\b)/$ENV{GO_PACKAGE}/g;
            }

            $updated =~ s/($pattern)/$values{$1}/g;
            next if $updated eq $contents;

            open my $out, ">:raw", $file or die;
            print $out $updated;
            close $out;
            print "$relative\n";
        }' "$pairs" "$ROOT")

    rm -f "$pairs"
}

rename_package_files() {
    local class package table go migration destination
    class=$(meta class_name)
    package=$(package_slug)
    table="$(snake "$package")_placeholder"
    go=$(go_package_name)

    rename_path src/php/src/Skeleton.php "src/php/src/$class.php"
    rename_path src/php/src/SkeletonServiceProvider.php "src/php/src/${class}ServiceProvider.php"
    rename_path src/php/src/Facades/Skeleton.php "src/php/src/Facades/$class.php"
    rename_path src/php/src/Console/Commands/SkeletonCommand.php "src/php/src/Console/Commands/${class}Command.php"
    rename_path src/go/skeleton.go "src/go/$go.go"
    rename_path src/go/skeleton_test.go "src/go/${go}_test.go"
    rename_path src/php/config/skeleton.php "src/php/config/$package.php"
    rename_path src/php/routes/skeleton.php "src/php/routes/$package.php"
    rename_path resources/boost/skills/skeleton "resources/boost/skills/$package-development"

    for migration in "$ROOT"/database/migrations/php/*create_skeleton_placeholder_table.php \
        "$ROOT"/database/migrations/rust/*create_skeleton_placeholder_table.rs \
        "$ROOT"/database/migrations/go/*create_skeleton_placeholder_table.go; do
        [ -e "$migration" ] || continue
        destination="$(dirname "$migration")/$(basename "$migration" | sed "s/create_skeleton_placeholder_table/create_${table}_table/")"
        mv "$migration" "$destination"
        track_removed "$migration"
        track_modified "$destination"
    done
}

remove_language_markers() {
    [ "${SELECTED_LANGUAGES[*]}" = php ] && return
    edit_file README.md 's/<!-- \@(end-)?languages -->\n//g;'
}

update_composer_json() {
    export VENDOR PACKAGE DESCRIPTION AUTHOR_NAME AUTHOR_EMAIL HAS_FACADE
    VENDOR=$(json_string "$(vendor_slug)")
    PACKAGE=$(json_string "$(package_slug)")
    DESCRIPTION=$(json_string "$(meta package_description)")
    AUTHOR_NAME=$(json_string "$(meta author_name)")
    AUTHOR_EMAIL=$(json_string "$(meta author_email)")
    HAS_FACADE=0
    contains facade ${SELECTED_FEATURES[@]+"${SELECTED_FEATURES[@]}"} && HAS_FACADE=1

    edit_file composer.json '
        my %seen;
        my $keywords = join ",\n", map { "        $_" } grep { ! $seen{$_}++ } (q~"laravel"~, $ENV{VENDOR}, $ENV{PACKAGE});
        my $authors = "        {\n            \"name\": $ENV{AUTHOR_NAME},\n            \"email\": $ENV{AUTHOR_EMAIL},\n            \"role\": \"Developer\"\n        }";
        s/^    "description": .*,$/    "description": $ENV{DESCRIPTION},/m;
        s/^(    "keywords": \[\n).*?(\n    \],)$/$1$keywords$2/ms;
        s/^(    "authors": \[\n).*?(\n    \],)$/$1$authors$2/ms;
        s/testbench package:purge-[^ "]+/testbench package:purge-skeleton/g;
        s/\n        "post-(?:install|update)-cmd": \[\n.*?\n        \],//sg;
        s/,\n            "aliases": \{.*?\n            \}//s unless $ENV{HAS_FACADE};'
}

update_cargo_toml() {
    export DESCRIPTION AUTHORS
    DESCRIPTION=$(json_string "$(meta package_description)")
    AUTHORS=$(json_string "$(meta author_name) <$(meta author_email)>")

    # TOML basic strings escape like JSON strings.
    edit_file Cargo.toml '
        s/^description = .*$/description = $ENV{DESCRIPTION}/m;
        s/^authors = .*$/authors = [$ENV{AUTHORS}]/m;'
}

squeeze_blank_lines() {
    edit_file "$1" 's/\n{3,}/\n\n/g; s/^\n+//;'
}

remove_chisel_markers() {
    local provider feature
    provider=$(provider_path)

    if [ ${#SELECTED_FEATURES[@]} -eq 0 ]; then
        remove_section "$provider" any-features
    else
        remove_section_markers "$provider" any-features
    fi

    if [ "${SELECTED_LANGUAGES[*]}" = php ]; then
        remove_marked_sections multilanguage
    else
        remove_marked_markers multilanguage
    fi

    for feature in ${SELECTED_FEATURES[@]+"${SELECTED_FEATURES[@]}"}; do
        remove_marked_markers "$feature"
    done
}

cleanup_empty_directories() {
    local path

    for path in resources/boost resources/views resources database/migrations database src/php/src/Console .github/workflows .github; do
        if [ -d "$ROOT/$path" ] && [ -z "$(ls -A "$ROOT/$path")" ]; then
            rmdir "$ROOT/$path"
            track_removed "$path"
        fi
    done
}

go_directories() {
    local directory

    for directory in src/go database/migrations/go resources/views/go; do
        [ -d "$ROOT/$directory" ] && echo "$directory"
    done
}

format_ports() {
    local directories=() directory file

    if contains rust "${SELECTED_LANGUAGES[@]}"; then
        replace_text Cargo.toml $'features = [\n] }' 'features = [] }'

        if ! command_exists cargo; then
            MANUAL_STEPS+=('Run `cargo fmt`: Cargo was not available to format the Rust package.')
        elif ! (cd "$ROOT" && cargo fmt > /dev/null 2>&1); then
            MANUAL_STEPS+=('Run `cargo fmt`: it could not format the Rust package; fix the error it reports first.')
        fi
    fi

    if contains go "${SELECTED_LANGUAGES[@]}"; then
        while IFS= read -r directory; do
            directories+=("$directory")
        done < <(go_directories)

        for directory in ${directories[@]+"${directories[@]}"}; do
            while IFS= read -r -d '' file; do
                # gofmt allows a single blank line; removed sections can leave more.
                [[ $file == *.go ]] && edit_file "$file" 's/\n{3,}/\n\n/g;'
            done < <(text_files "$ROOT/$directory")
        done

        if [ ${#directories[@]} -gt 0 ] && command_exists gofmt; then
            (cd "$ROOT" && gofmt -w "${directories[@]}")
        fi
    fi
}

collapse_language_directory() {
    local path=$1

    [ -d "$ROOT/$path/php" ] || return

    mv "$ROOT/$path/php" "$ROOT/$path-php"
    rmdir "$ROOT/$path"
    mv "$ROOT/$path-php" "$ROOT/$path"
    track_removed "$path/php"
}

merge_php_readme() {
    [ -f "$ROOT/README.md" ] && [ -f "$ROOT/src/php/README.md" ] || return

    export PHP_README="$ROOT/src/php/README.md"
    edit_file README.md '
        my $php = do { local $/; open my $handle, "<", $ENV{PHP_README} or die; <$handle> };
        $php =~ s/\s+\z//;
        s/<!-- \@languages -->.*?<!-- \@end-languages -->\n/$php\n/s;'
    remove_path src/php/README.md
}

flatten_php_package() {
    local item file relative

    remove_path spec
    remove_lines_containing .github/workflows/php.yml 'paths-ignore:'
    remove_lines_containing .gitattributes /spec /src/php/README.md
    rename_path .github/workflows/php.yml .github/workflows/tests.yml
    merge_php_readme
    edit_file README.md 's/^This is the \[Laravel\]\(https:\/\/laravel\.com\) package for .*\n\n//m;'
    replace_text .agents/skills/package-php/SKILL.md ' Do not use for the packages in other languages.' ''

    # With one language, the PHP conventions open the shared conventions section.
    edit_file AGENTS.md 's/## PHP Package\n\n((?:- [^\n]*\n)+)\n## Conventions\n\n/## Conventions\n\n$1/;'

    collapse_language_directory database/migrations
    collapse_language_directory resources/views

    mv "$ROOT/src/php/src" "$ROOT/src-php"

    for item in "$ROOT"/src/php/* "$ROOT"/src/php/.[!.]*; do
        [ -e "$item" ] || continue
        move_path "$item" "$ROOT/$(basename "$item")"
    done

    rmdir "$ROOT/src/php" "$ROOT/src"
    mv "$ROOT/src-php" "$ROOT/src"
    track_removed src/php

    while IFS= read -r -d '' file; do
        relative=$(rel_path "$file")

        replace_text "$relative" \
            ' --configuration=src/php/phpunit.xml.dist' '' \
            ' --configuration=src/php/phpstan.neon.dist' '' \
            ' --test-directory=src/php/tests' '' \
            ' --config=src/php/pint.json' '' \
            "__DIR__.'/../../../" "__DIR__.'/../" \
            database/migrations/php database/migrations \
            resources/views/php resources/views \
            workflows/php.yml workflows/tests.yml \
            /php.yml? /tests.yml? \
            ' for Laravel</h1>' '</h1>' \
            src/php/src src \
            src/php/ '' \
            src/php src

        case $relative in
            phpunit.xml.dist | phpstan.neon.dist) replace_text "$relative" ../../ '' ;;
            .github/workflows/tests.yml) replace_text "$relative" 'name: php' 'name: tests' ;;
        esac
    done < <(text_files "$ROOT")

    flatten_tracked_paths
}

flatten_tracked_paths() {
    local paths=() path

    for path in ${MODIFIED[@]+"${MODIFIED[@]}"}; do
        case $path in
            src/php/src/*) path=src/${path#src/php/src/} ;;
            src/php/*) path=${path#src/php/} ;;
            database/migrations/php/*) path=database/migrations/${path#database/migrations/php/} ;;
            resources/views/php/*) path=resources/views/${path#resources/views/php/} ;;
            .github/workflows/php.yml) path=.github/workflows/tests.yml ;;
        esac

        paths+=("$path")
    done

    MODIFIED=(${paths[@]+"${paths[@]}"})
}

remove_scripts() {
    remove_path "$SCRIPT"
    remove_path "$SHIM"
}

link_claude_guidance() {
    link_or_copy_path AGENTS.md CLAUDE.md
    link_or_copy_path .agents .claude
}

format_php() {
    local config=pint.json output
    [ -f "$ROOT/src/php/pint.json" ] && config=src/php/pint.json

    if ! command_exists php || [ ! -f "$ROOT/vendor/bin/pint" ]; then
        MANUAL_STEPS+=('Run `composer install` and `composer lint`: Pint was not installed to format the PHP package.')
        return 0
    fi

    if ! output=$(cd "$ROOT" && php vendor/bin/pint --config="$config" 2>&1); then
        ERRORS+=("Code formatting failed: $output")
        return 1
    fi
}

run_git() {
    local output

    if ! output=$(cd "$ROOT" && "$@" 2>&1); then
        GIT_OUTPUT=$output
        return 1
    fi
}

create_github_repository() {
    local repository backup
    repository=$(meta package_name)

    if ! run_git git rev-parse --is-inside-work-tree && ! run_git git init; then
        ERRORS+=("Git repository initialization failed: $GIT_OUTPUT")
        return 1
    fi

    run_git git remote remove origin

    if ! run_git gh repo create "$repository" "--$GITHUB_VISIBILITY" --source=. --remote=origin; then
        ERRORS+=("GitHub repository creation failed: $GIT_OUTPUT")
        return 1
    fi

    backup=$(mktemp -d)
    cp "$ROOT/$SCRIPT" "$ROOT/$SHIM" "$backup" 2> /dev/null
    remove_scripts

    if ! run_git git add --all ||
        ! run_git git -c "user.name=$(meta author_name)" -c "user.email=$(meta author_email)" commit -m 'Initial commit' ||
        ! run_git git branch -M main ||
        ! run_git git push -u origin main; then
        cp "$backup"/* "$ROOT" 2> /dev/null
        rm -rf "$backup"
        ERRORS+=("Initial commit push failed: $GIT_OUTPUT")
        return 1
    fi

    rm -rf "$backup"
}

configure() {
    local item has_php=0
    contains php "${SELECTED_LANGUAGES[@]}" && has_php=1
    CONFIGURED=1

    replace_package_readme
    replace_package_agents_markdown
    replace_placeholders
    rename_package_files
    remove_language_markers
    [ $has_php -eq 1 ] && update_composer_json
    update_cargo_toml

    remove_path .agents/skills/skeleton-development
    remove_path .github/workflows/configure.yml

    for item in "${LANGUAGES[@]}"; do
        contains "$item" "${SELECTED_LANGUAGES[@]}" || remove_language "$item"
    done

    squeeze_blank_lines .gitignore

    for item in "${FEATURES[@]}"; do
        contains "$item" ${SELECTED_FEATURES[@]+"${SELECTED_FEATURES[@]}"} || remove_feature "$item"
    done

    for item in "${TOOLS[@]}"; do
        contains "$item" ${SELECTED_TOOLS[@]+"${SELECTED_TOOLS[@]}"} || remove_tool "$item"
    done

    remove_chisel_markers
    cleanup_empty_directories
    format_ports

    [ "${SELECTED_LANGUAGES[*]}" = php ] && flatten_php_package

    link_claude_guidance

    if [ $has_php -eq 1 ]; then
        format_php || return 1
    fi

    if [ "$GITHUB_MODE" = create ]; then
        create_github_repository || return 1
    fi

    for item in ${SELECTED_TOOLS[@]+"${SELECTED_TOOLS[@]}"}; do
        add_tool "$item"
    done

    [ "$GITHUB_MODE" = create ] || remove_scripts

    if [ $has_php -eq 1 ] && command_exists composer && [ -d "$ROOT/vendor" ]; then
        (cd "$ROOT" && composer dump-autoload --quiet > /dev/null 2>&1)
    fi

    return 0
}

# Input

flagged() {
    local key name

    for key in "$@"; do
        name="FLAG_$key"
        [ "${!name}" = 1 ] && echo "$key"
    done
}

read_selection() {
    local target=$1
    shift
    local items=() line

    while IFS= read -r line; do
        [ -n "$line" ] && items+=("$line")
    done < <(flagged "$@")

    [ ${#items[@]} -eq 0 ] && items=("$@")

    eval "$target=(\"\${items[@]}\")"
}

option_error() {
    echo "$1" >&2
    echo >&2
    print_help
    exit 1
}

find_option() {
    local key

    for key in "${LANGUAGES[@]}" "${FEATURES[@]}" "${TOOLS[@]}"; do
        [ "$(option_name "$key")" = "$1" ] && echo "flag:$key" && return
    done

    for key in "${FIELDS[@]}"; do
        [ "$(option_name "$key")" = "$1" ] && echo "field:$key" && return
    done

    case $1 in
        no-interaction) echo 'flag:no_interaction' ;;
        help) echo 'flag:help' ;;
        ansi | no-ansi | verbose | quiet) echo 'flag:ignored' ;;
        installer-dir) echo 'value:installer_dir' ;;
    esac
}

parse_options() {
    local argument name value option kind key

    while [ $# -gt 0 ]; do
        argument=$1
        shift

        case $argument in
            -n) NO_INTERACTION=1 ;;
            -h) SHOW_HELP=1 ;;
            -v | -vv | -vvv | -q) ;;
            --*)
                name=${argument#--}
                value=
                local has_value=0

                if [[ $name == *=* ]]; then
                    value=${name#*=}
                    name=${name%%=*}
                    has_value=1
                fi

                option=$(find_option "$name")
                kind=${option%%:*}
                key=${option#*:}

                case $kind in
                    flag)
                        [ $has_value -eq 1 ] && option_error "The \"--$name\" option does not accept a value."

                        case $key in
                            no_interaction) NO_INTERACTION=1 ;;
                            help) SHOW_HELP=1 ;;
                            ignored) ;;
                            *) printf -v "FLAG_$key" 1 ;;
                        esac
                        ;;
                    value)
                        if [ $has_value -eq 0 ]; then
                            [ $# -gt 0 ] || option_error "The \"--$name\" option requires a value."
                            value=$1
                            shift
                        fi

                        INSTALLER_DIR=$value
                        ;;
                    field)
                        if [ $has_value -eq 0 ] && [ $# -gt 0 ] && [[ $1 != -* ]]; then
                            value=$1
                            has_value=1
                            shift
                        fi

                        if [ $has_value -eq 1 ]; then
                            printf -v "OPTION_$key" '%s' "$value"
                            printf -v "OPTION_SET_$key" 1
                        fi
                        ;;
                    *)
                        option_error "The \"--$name\" option does not exist."
                        ;;
                esac
                ;;
            -*)
                option_error "The \"$argument\" option does not exist."
                ;;
            *)
                option_error "No arguments expected, got \"$argument\"."
                ;;
        esac
    done
}

print_help() {
    local key

    echo "Usage: bash $SCRIPT [options]"
    echo
    echo 'Options:'
    printf '  %s--%-24s%s\n' '-n, ' no-interaction 'Run non-interactively with all defaults'
    printf '  %s--%-24s%s\n' '    ' ansi 'Force ANSI output'
    printf '  %s--%-24s%s\n' '-v, ' verbose 'Increase verbosity of output'
    printf '  %s--%-24s%s\n' '    ' installer-dir 'Directory specified by the Laravel installer'

    for key in "${LANGUAGES[@]}"; do
        printf '  %s--%-24s%s\n' '    ' "$(option_name "$key")" "Include the $(label "$key") package"
    done

    for key in "${FEATURES[@]}" "${TOOLS[@]}"; do
        printf '  %s--%-24s%s\n' '    ' "$(option_name "$key")" "Include $(label "$key")"
    done

    for key in "${FIELDS[@]}"; do
        printf '  %s--%-24s%s\n' '    ' "$(option_name "$key")" "$(label "$key")"
    done

    printf '  %s--%-24s%s\n' '-h, ' help 'Show usage information'
}

is_agent() {
    local variable

    if [ -n "$(echo "${AI_AGENT:-}" | tr -d '[:space:]')" ]; then
        return 0
    fi

    for variable in CURSOR_AGENT GEMINI_CLI CODEX_SANDBOX CODEX_CI CODEX_THREAD_ID AUGMENT_AGENT OPENCODE_CLIENT OPENCODE \
        AMP_CURRENT_THREAD_ID CLAUDECODE CLAUDE_CODE REPL_ID COPILOT_MODEL COPILOT_ALLOW_ALL COPILOT_GITHUB_TOKEN COPILOT_CLI \
        ANTIGRAVITY_AGENT PI_CODING_AGENT KIRO_AGENT_PATH; do
        [ -n "${!variable+set}" ] && return 0
    done

    [ -e /opt/.devin ]
}

is_non_interactive() {
    [ $NO_INTERACTION -eq 1 ] || [ "${COMPOSER_NO_INTERACTION:-}" = 1 ] || [ ! -t 0 ] || is_agent
}

# Interactive prompts

if [ -t 1 ]; then
    BOLD=$'\e[1m'
    DIM=$'\e[2m'
    GREEN=$'\e[32m'
    RED=$'\e[31m'
    YELLOW=$'\e[33m'
    CYAN=$'\e[36m'
    RESET=$'\e[0m'
else
    BOLD= DIM= GREEN= RED= YELLOW= CYAN= RESET=
fi

prompt_text() {
    local field=$1 default value error

    default=$(default_value "$field")

    while true; do
        echo
        echo "${CYAN}$(label "$field")${RESET} ${DIM}$(description "$field")${RESET}"
        read -r -p "  > ${default:+[$default] }" value || exit 1
        value=${value:-$default}

        if [ -z "$value" ]; then
            echo "  ${RED}Required.${RESET}"
            continue
        fi

        error=$(validate "$field" "$value")

        if [ -n "$error" ]; then
            echo "  ${RED}$error${RESET}"
            continue
        fi

        set_meta "$field" "$value"
        return
    done
}

prompt_selection() {
    local title=$1 target=$2 required=$3
    shift 3
    local keys=("$@") defaults=() chosen=() key answer word valid info hint=', or none'
    [ -n "$required" ] && hint=

    eval "defaults=(\${$target[@]+\"\${$target[@]}\"})"

    while true; do
        echo
        echo "${CYAN}$title${RESET}"

        for key in "${keys[@]}"; do
            info=$(description "$key")
            info=${info:-$(label "$key")}

            if contains "$key" ${defaults[@]+"${defaults[@]}"}; then
                printf '  %s[x]%s %-16s %s\n' "$GREEN" "$RESET" "$(option_name "$key")" "${DIM}$info${RESET}"
            else
                printf '  [ ] %-16s %s\n' "$(option_name "$key")" "${DIM}$info${RESET}"
            fi
        done

        read -r -p "  Press Enter to keep, or list the ones to include$hint: " answer || exit 1

        if [ -z "$answer" ]; then
            chosen=(${defaults[@]+"${defaults[@]}"})
        elif [ "$answer" = none ] && [ -z "$required" ]; then
            chosen=()
        else
            chosen=()
            valid=1

            for word in ${answer//,/ }; do
                word=${word//-/_}

                if contains "$word" "${keys[@]}"; then
                    contains "$word" ${chosen[@]+"${chosen[@]}"} || chosen+=("$word")
                else
                    echo "  ${RED}Unknown option: ${word//_/-}${RESET}"
                    valid=0
                fi
            done

            [ $valid -eq 1 ] || continue
        fi

        if [ -n "$required" ] && [ ${#chosen[@]} -eq 0 ]; then
            echo "  ${RED}Select at least one.${RESET}"
            continue
        fi

        local ordered=()

        for key in "${keys[@]}"; do
            contains "$key" ${chosen[@]+"${chosen[@]}"} && ordered+=("$key")
        done

        eval "$target=(\${ordered[@]+\"\${ordered[@]}\"})"
        return
    done
}

prompt_confirm() {
    local answer
    read -r -p "$1 [y/N] " answer || exit 1
    [[ $answer == [yY]* ]]
}

setup_github_config() {
    local answer

    if ! command_exists gh; then
        echo "${YELLOW}GitHub CLI was not found. Repository creation will be skipped.${RESET}"
        return
    fi

    if ! gh_is_authenticated; then
        echo "${YELLOW}GitHub CLI is not authenticated. Repository creation will be skipped.${RESET}"
        return
    fi

    echo
    prompt_confirm 'Create a GitHub repository now?' || return

    while true; do
        read -r -p 'Repository visibility (private/public) [private] ' answer || exit 1

        case ${answer:-private} in
            private | public)
                GITHUB_VISIBILITY=${answer:-private}
                break
                ;;
        esac
    done

    GITHUB_MODE=create
}

run_interactive() {
    local field step

    echo
    echo "${BOLD} Configure your Laravel package ${RESET}"

    for field in "${FIELDS[@]}"; do
        prompt_text "$field"
    done

    read_selection SELECTED_LANGUAGES "${LANGUAGES[@]}"
    prompt_selection 'Package Languages' SELECTED_LANGUAGES required "${LANGUAGES[@]}"
    read_selection SELECTED_FEATURES "${FEATURES[@]}"
    prompt_selection 'Package Features' SELECTED_FEATURES '' "${FEATURES[@]}"
    read_selection SELECTED_TOOLS "${TOOLS[@]}"
    prompt_selection 'Package Tools' SELECTED_TOOLS '' "${TOOLS[@]}"

    setup_github_config

    if [ "$GITHUB_MODE" = create ]; then
        echo
        echo "${GREEN}GitHub URL${RESET} https://github.com/$(meta package_name)"
        echo
        echo 'Creating GitHub repository and pushing the initial commit...'
    else
        echo
        echo 'Configuring the package...'
    fi

    if ! configure; then
        for step in "${ERRORS[@]}"; do
            echo "${RED}$step${RESET}" >&2
        done

        return 1
    fi

    if [ ${#TOOL_STEPS[@]} -gt 0 ] || [ ${#MANUAL_STEPS[@]} -gt 0 ]; then
        echo
        echo "${BOLD}Next Steps${RESET}"

        for step in ${TOOL_STEPS[@]+"${TOOL_STEPS[@]}"} ${MANUAL_STEPS[@]+"${MANUAL_STEPS[@]}"}; do
            echo "  • $step"
        done

        if [ -n "$INSTALLER_DIR" ]; then
            echo
            echo "  You can start your local development using: cd $INSTALLER_DIR"
            echo "  ${BOLD}New to Laravel?${RESET} Check out our package documentation: https://laravel.com/docs/packages"
            echo "  ${BOLD}Build something amazing!${RESET}"
        fi
    fi

    echo
    echo "${GREEN}Package configured successfully${RESET}"
}

run_non_interactive() {
    use_defaults

    if [ ${#ERRORS[@]} -gt 0 ]; then
        write_json false
        return 1
    fi

    read_selection SELECTED_LANGUAGES "${LANGUAGES[@]}"
    read_selection SELECTED_FEATURES "${FEATURES[@]}"
    read_selection SELECTED_TOOLS "${TOOLS[@]}"

    if configure; then
        write_json true
    else
        write_json false
        return 1
    fi
}

main() {
    if ! command_exists perl; then
        echo 'Perl is required to configure the package. It ships with macOS, Linux, and Git for Windows.' >&2
        return 1
    fi

    parse_options "$@"

    if [ $SHOW_HELP -eq 1 ]; then
        print_help
        return 0
    fi

    if is_non_interactive; then
        run_non_interactive
    else
        run_interactive
    fi
}

main "$@"
