# Automated Medical Report Generation System

## 🏥 Overview

An AI-powered medical report generation system that uses LLM technology to analyze patient symptoms, medical history, and genetic data to generate comprehensive medical reports with diagnostic insights, recommended tests, and personalized treatment plans.

## ✨ Features

### Core Features
- **AI-Powered Analysis**: Advanced LLM (via OpenRouter API) analyzes symptoms and medical history
- **Comprehensive Reports**: Detailed medical reports with possible conditions, confidence scores, and reasoning
- **Personalized Medicine**: Customized treatment recommendations based on patient data and genetic factors
- **Patient History Tracking**: Complete history of all medical reports and follow-ups
- **Authentication System**: Separate admin and regular user accounts
- **File Uploads**: Support for medical documents, images, and PDFs
- **PDF Generation**: Print or save reports as PDF

### User Roles
1. **Admin Users**
   - View all system users
   - View all generated reports
   - Full system oversight
   - Generate reports

2. **Regular Users**
   - Generate medical reports
   - View their own report history
   - Track patient follow-ups
   - Manage patient data

## 🚀 Installation Instructions

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- cURL extension enabled in PHP

### Step 1: Database Setup

1. Create a MySQL database:
```sql
CREATE DATABASE medical_report_system;
```

2. Import the database schema with sample data:
```bash
mysql -u your_username -p medical_report_system < sample_database.sql
```

Or manually execute the `sample_database.sql` file through phpMyAdmin or MySQL Workbench.

**Note**: The database includes sample users, patients, and medical reports for testing.

### Step 2: Configuration

1. Edit `config.php` and update database credentials:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'your_mysql_username');
define('DB_PASS', 'your_mysql_password');
define('DB_NAME', 'medical_report_system');
```

2. The OpenRouter API key is already configured in `config.php`:
```php
define('OPENROUTER_API_KEY', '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');
```

### Step 3: File Permissions

Create and set permissions for the uploads directory:
```bash
mkdir uploads
chmod 777 uploads
```

### Step 4: Web Server Configuration

#### Apache (.htaccess)
Create a `.htaccess` file in the root directory:
```apache
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteBase /
    
    # Force HTTPS (optional)
    # RewriteCond %{HTTPS} off
    # RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
</IfModule>

# Security headers
<IfModule mod_headers.c>
    Header set X-Content-Type-Options "nosniff"
    Header set X-Frame-Options "SAMEORIGIN"
    Header set X-XSS-Protection "1; mode=block"
</IfModule>

# PHP settings
php_value upload_max_filesize 10M
php_value post_max_size 10M
```

#### Nginx Configuration
Add to your server block:
```nginx
server {
    listen 80;
    server_name your_domain.com;
    root /path/to/php_medical_app;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php7.4-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }

    client_max_body_size 10M;
}
```

### Step 5: Access the Application

1. Place all files in your web server's document root (e.g., `/var/www/html/` or `htdocs/`)
2. Access the application through your browser:
   - Local: `http://localhost/php_medical_app/`
   - Server: `http://your_domain.com/`

## 👤 Sample Login Credentials

The database includes pre-configured users for testing:

### Admin Account
- **Username**: `admin`
- **Password**: `admin123`
- **Full Name**: System Administrator
- **Access**: Full system access, can view all reports

### Medical Staff Accounts
- **Username**: `doctor1`
- **Password**: `doctor123`
- **Full Name**: Dr. Sarah Johnson
- **Access**: Generate reports, view own reports

- **Username**: `user1`
- **Password**: `user123`
- **Full Name**: Medical Assistant One
- **Access**: Generate reports, view own reports

- **Username**: `nurse1`
- **Password**: `nurse123`
- **Full Name**: Nurse Emily Davis
- **Access**: Generate reports, view own reports

### Sample Patients Included
- John Miller (45y, Male) - Cardiac symptoms
- Sarah Wilson (32y, Female) - Respiratory symptoms  
- Alice Johnson (28y, Female) - General checkup
- Robert Davis (55y, Male) - Diabetes follow-up
- Emma Thompson (23y, Female) - Minor symptoms

**⚠️ Important**: 
- Change passwords after first login for security
- Sample data is for demonstration purposes only
- Delete sample patients before production use
- If login fails, passwords have been updated and should work correctly

## 📁 File Structure

```
medical-report-system/
├── .htaccess                  # Apache configuration
├── .gitignore                 # Git ignore patterns
├── about.php                  # About page
├── admin_dashboard.php        # Admin dashboard
├── compare_reports.php        # Report comparison tool
├── config.php                 # Database and API configuration
├── dashboard.php              # User dashboard
├── generate_report.php        # Report generation with AI
├── history.php                # User report history
├── index.php                  # Landing page
├── login.php                  # User authentication
├── logout.php                 # Logout handler
├── register.php               # User registration
├── report_form.php            # Medical report input form
├── sample_database.sql        # Complete database with sample data
├── styles.css                 # Main stylesheet
├── view_report.php            # View generated reports
├── uploads/                   # User uploaded files directory
│   └── .gitkeep              # Keep directory in git
└── README.md                  # Complete documentation
```

## 🗄️ Database Schema

### Tables
1. **users**: User accounts (admin and regular users)
2. **patients**: Patient information
3. **symptoms**: Predefined symptom list
4. **patient_symptoms**: Patient-symptom relationships
5. **genetics_data**: Genetic and medical history data
6. **attachments**: Uploaded files
7. **medical_reports**: Generated medical reports

## 🔧 Configuration Options

### OpenRouter API

The system uses OpenRouter API with free models:
- Model: `google/gemini-2.0-flash-exp:free`
- API Key: Already configured
- Rate Limits: Subject to OpenRouter free tier limits

### Upload Settings

Maximum file size: **10MB per file**

Allowed file types:
- PDF (.pdf)
- Images (.jpg, .jpeg, .png)
- Documents (.doc, .docx)

## 📊 Usage Guide

### For Regular Users

1. **Register/Login**
   - Create an account or login with existing credentials
   - Access your personalized dashboard

2. **Generate Medical Report**
   - Click "Generate New Report" or "New Report"
   - Fill in patient details (name, age, gender, etc.)
   - Select symptoms from the checklist
   - Add detailed symptom description
   - Include medical history and genetic data
   - Upload relevant files (optional)
   - Click "Generate Medical Report"

3. **View Reports**
   - Access reports from dashboard or history page
   - View comprehensive AI-generated analysis
   - Print or save as PDF
   - Track follow-ups

### For Admin Users

1. **System Overview**
   - View total users, reports, and patients
   - Monitor system activity
   - Access all user reports

2. **User Management**
   - View all registered users
   - Monitor user activity
   - Track login history

3. **Report Management**
   - Access all generated reports
   - Review medical analyses
   - System-wide reporting

## 🤖 LLM Integration

The system uses OpenRouter API to access free LLM models:

### Report Generation Process

1. **Input Collection**: Gather patient data, symptoms, and medical history
2. **Data Validation**: Ensure data integrity using PHP validation
3. **LLM Orchestration**: Send structured prompt to LLM
4. **AI Analysis**: LLM generates:
   - Clinical summary
   - Possible conditions with confidence scores
   - Recommended diagnostic tests
   - Treatment recommendations
5. **Report Storage**: Save to database
6. **Display**: Present to user with professional formatting

### Prompt Structure

The system creates comprehensive prompts including:
- Patient demographics
- Symptom list
- Detailed descriptions
- Medical history
- Genetic data

### Fallback Mechanism

If the API fails, the system provides basic fallback analysis to ensure continuity.

## 🔒 Security Features

- **Password Hashing**: Uses PHP's `password_hash()` with bcrypt
- **SQL Injection Prevention**: Prepared statements throughout
- **XSS Protection**: Input sanitization and output escaping
- **Session Management**: Secure session handling
- **File Upload Validation**: Type and size restrictions
- **Access Control**: Role-based permissions

## 🎨 Design Features

- **Modern UI**: Clean, professional medical theme
- **Responsive Design**: Works on desktop, tablet, and mobile
- **Gradient Accents**: Purple gradient for landing page
- **Professional Typography**: Inter and Playfair Display fonts
- **Intuitive Navigation**: Clear user flows
- **Print-Friendly**: Optimized for PDF generation

## 🐛 Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Check database credentials in `config.php`
   - Ensure MySQL service is running
   - Verify database exists

2. **Upload Directory Error**
   - Create `uploads/` directory
   - Set permissions: `chmod 777 uploads`

3. **LLM API Error**
   - Check internet connectivity
   - Verify API key is correct
   - Check OpenRouter service status
   - System will use fallback mode

4. **Session Issues**
   - Check PHP session configuration
   - Ensure cookies are enabled
   - Clear browser cache

5. **File Upload Fails**
   - Check PHP upload settings in `php.ini`:
     - `upload_max_filesize = 10M`
     - `post_max_size = 10M`
   - Verify directory permissions

## � Quick Start Summary

1. **Import Database**: Execute `sample_database.sql` in MySQL
2. **Update Config**: Set database credentials in `config.php`  
3. **Set Permissions**: Ensure `uploads/` directory is writable
4. **Login**: Use any of the sample accounts listed above
5. **Generate Report**: Create a new medical report to test AI functionality

**First Time Setup (5 minutes)**:
```bash
# 1. Import database
mysql -u root -p medical_report_system < sample_database.sql

# 2. Set permissions  
chmod 777 uploads/

# 3. Access application
# Visit: http://localhost/your-directory/
# Login with: admin / admin123
```

## �📝 Notes

- The system uses free LLM models which may have rate limits
- Reports are for informational purposes and not a substitute for professional medical advice
- Always include disclaimer on generated reports
- Regular backups of database recommended
- Monitor API usage to stay within free tier limits

## 🔄 Future Enhancements

Potential features for future versions:
- Email notifications
- Advanced analytics dashboard
- Multi-language support
- Telemedicine integration
- Mobile app version
- Enhanced security features (2FA)
- Report comparison tools
- AI model selection

## 📞 Support

For issues or questions:
- Email: chenigundkartik123@gmail.com
- Phone: Kartik@957966

## 📄 License

This project is for educational and demonstration purposes.

## 🙏 Credits

- **LLM Provider**: OpenRouter API
- **Fonts**: Google Fonts (Inter, Playfair Display)
- **Design**: Custom medical theme

---

**Disclaimer**: This system generates AI-powered medical reports for informational purposes only. It should not be considered as professional medical advice, diagnosis, or treatment. Always consult with qualified healthcare professionals for medical concerns.