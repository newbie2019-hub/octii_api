#!/bin/bash

# Script to verify PHP upload configuration
# Run this script to check if the upload limits are correctly configured

echo "==================================="
echo "PHP Upload Configuration Checker"
echo "==================================="
echo ""

# Check if running inside Sail
if command -v sail &> /dev/null; then
    echo "✓ Laravel Sail detected"
    PHP_CMD="sail php"
else
    PHP_CMD="php"
fi

echo "Checking PHP configuration..."
echo ""

# Function to get PHP config value
get_php_config() {
    $PHP_CMD -r "echo ini_get('$1');"
}

# Check upload_max_filesize
upload_max=$(get_php_config "upload_max_filesize")
echo "upload_max_filesize: $upload_max"
if [[ "$upload_max" == "200M" ]]; then
    echo "  ✓ Correctly set to 200M"
else
    echo "  ✗ Expected 200M, got $upload_max"
fi
echo ""

# Check post_max_size
post_max=$(get_php_config "post_max_size")
echo "post_max_size: $post_max"
if [[ "$post_max" == "200M" ]]; then
    echo "  ✓ Correctly set to 200M"
else
    echo "  ✗ Expected 200M, got $post_max"
fi
echo ""

# Check max_execution_time
max_exec=$(get_php_config "max_execution_time")
echo "max_execution_time: ${max_exec}s"
if [[ "$max_exec" -ge 300 ]] || [[ "$max_exec" == "0" ]]; then
    echo "  ✓ Sufficient (${max_exec}s)"
else
    echo "  ✗ Should be at least 300s, got ${max_exec}s"
fi
echo ""

# Check memory_limit
memory=$(get_php_config "memory_limit")
echo "memory_limit: $memory"
if [[ "$memory" == "512M" ]] || [[ "$memory" == "-1" ]]; then
    echo "  ✓ Sufficient ($memory)"
else
    echo "  ⚠ Expected 512M, got $memory"
fi
echo ""

echo "==================================="
echo "Summary"
echo "==================================="

# Overall check
if [[ "$upload_max" == "200M" ]] && [[ "$post_max" == "200M" ]]; then
    echo "✓ Upload limits are correctly configured!"
    echo ""
    echo "You can now upload files up to 200MB."
else
    echo "✗ Configuration needs attention!"
    echo ""
    echo "To fix:"
    echo "1. Stop your containers: sail down"
    echo "2. Restart them: sail up -d"
    echo "3. Run this script again to verify"
fi
echo ""

