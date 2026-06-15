#!/bin/bash

# ==========================================
# MySQL Database Setup Script (Linux/Mac)
# Subconscious Social Application
# ==========================================

echo "=========================================="
echo "Subconscious Social - Database Setup"
echo "=========================================="
echo ""

# Check if MySQL is installed
if ! command -v mysql &> /dev/null; then
    echo "ERROR: MySQL is not installed or not in PATH"
    echo "Please install MySQL first"
    exit 1
fi

echo "MySQL found!"
echo ""

# Get script directory
SCRIPT_DIR="$( cd "$( dirname "${BASH_SOURCE[0]}" )" && pwd )"

# Prompt for MySQL credentials
read -p "Enter MySQL username (default: root): " MYSQL_USER
MYSQL_USER=${MYSQL_USER:-root}

echo ""
echo "Enter MySQL password for user '$MYSQL_USER':"
read -s MYSQL_PASS

echo ""

# Create the database and tables
echo "Step 1: Creating database and tables..."
mysql -u "$MYSQL_USER" -p"$MYSQL_PASS" < "$SCRIPT_DIR/schema.sql"

if [ $? -ne 0 ]; then
    echo "ERROR: Failed to create database schema"
    exit 1
fi

echo "Database schema created successfully!"
echo ""

# Ask if user wants to load seed data
read -p "Do you want to load demo data? (Y/N): " LOAD_SEED

if [[ $LOAD_SEED =~ ^[Yy]$ ]]; then
    echo ""
    echo "Step 2: Loading seed data..."
    mysql -u "$MYSQL_USER" -p"$MYSQL_PASS" < "$SCRIPT_DIR/seed_data.sql"
    
    if [ $? -ne 0 ]; then
        echo "WARNING: Failed to load seed data"
    else
        echo "Seed data loaded successfully!"
        echo ""
        echo "Demo users created with password: password123"
        echo "- sarah@gmail.com"
        echo "- mike@gmail.com"
        echo "- emma@gmail.com"
        echo "- alex@gmail.com"
    fi
fi

echo ""
echo "=========================================="
echo "Database setup complete!"
echo "=========================================="
echo ""
echo "Database Name: subconscious_social"
echo ""
echo "Next steps:"
echo "1. Update your PHP database configuration"
echo "2. Test the connection"
echo "3. Start building your backend API"
echo ""
