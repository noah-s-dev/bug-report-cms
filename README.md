# Bug Report CMS

A comprehensive bug tracking and management system built with PHP and MySQL, designed to streamline the bug reporting and resolution process for development teams.

## 🚀 Project Overview

Bug Report CMS is a modern, user-friendly bug tracking system that enables development teams to efficiently manage, track, and resolve software issues. Built with security and usability in mind, it provides a robust platform for bug lifecycle management from initial reporting to final resolution.

The system features role-based access control, real-time status updates, comprehensive filtering and search capabilities, and a responsive design that works seamlessly across all devices. Whether you're a small development team or a large organization, this CMS provides the tools you need to maintain high software quality standards.

## 🛠️ Technologies Used

- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+ / MariaDB 10.2+
- **Frontend**: HTML5, CSS3, JavaScript (ES6+)
- **Styling**: Custom CSS with modern design principles
- **Security**: CSRF protection, SQL injection prevention, XSS protection
- **Architecture**: MVC-like structure with object-oriented programming
- **Server**: Apache/Nginx compatible
- **Browser Support**: Modern browsers (Chrome, Firefox, Safari, Edge)

## ✨ Key Features

### 🔐 **Authentication & Security**
- Secure user authentication system
- Role-based access control (Admin, Tester, User)
- CSRF token protection
- Password hashing with bcrypt
- Session management
- Input sanitization and validation

### 🐛 **Bug Management**
- Create, edit, and delete bug reports
- Comprehensive bug information tracking
- Severity and priority classification
- Status tracking (Open, In Progress, Resolved, Closed)
- Environment and browser information
- Steps to reproduce documentation
- Expected vs. actual results tracking

### 👥 **User Management**
- User registration and profile management
- Role assignment and management
- User activity tracking
- Account activation/deactivation
- Password change functionality

### 🔍 **Search & Filtering**
- Advanced search functionality
- Filter by status, severity, priority
- Date range filtering
- User assignment filtering
- Real-time search results

### 📊 **Dashboard & Analytics**
- Comprehensive statistics overview
- Bug count by status and severity
- Recent activity tracking
- User performance metrics
- Visual data representation

### 📱 **Responsive Design**
- Mobile-first responsive design
- Cross-browser compatibility
- Modern UI/UX principles
- Accessible design elements
- Touch-friendly interface

## 👤 User Roles

### **Administrator (Admin)**
- Full system access and control
- User management (create, edit, delete, role assignment)
- Bug report management across all users
- System configuration and maintenance
- Access to all features and reports

### **Tester**
- Create and manage bug reports
- Assign bugs to developers
- Update bug status and progress
- Access to testing-specific features
- View and edit assigned bugs

### **User**
- Create bug reports
- View and edit own bug reports
- Update personal profile
- Basic system access
- Limited to personal bug management

## 📁 Project Structure

```
bug-report-cms/
├── assets/
│   └── css/
│       └── style.css          # Main stylesheet with modern design
├── config/
│   └── config.php             # Application configuration and constants
├── includes/
│   ├── Database.php           # Database connection and query management
│   ├── User.php               # User authentication and management
│   ├── BugReport.php          # Bug report CRUD operations
│   └── functions.php          # Utility functions and helpers
├── sql/
│   └── setup.sql              # Database schema and sample data
├── index.php                  # Main dashboard and bug listing
├── login.php                  # User authentication
├── register.php               # User registration
├── create_bug.php             # Bug report creation form
├── view_bug.php               # Bug report details and comments
├── edit_bug.php               # Bug report editing
├── delete_bug.php             # Bug report deletion
├── profile.php                # User profile management
├── users.php                  # User management (admin only)
├── logout.php                 # Session termination
└── README.md                  # Project documentation
```

## 🚀 Setup Instructions

### **Prerequisites**
- PHP 7.4 or higher
- MySQL 5.7 or higher / MariaDB 10.2 or higher
- Web server (Apache/Nginx)
- PHP extensions: PDO, PDO_MySQL, session

### **Installation Steps**

1. **Clone or Download the Project**
   ```bash
   git clone https://github.com/noah-s-dev/bug-report-cms.git
   cd bug-report-cms
   ```

2. **Configure Database**
   - Create a new MySQL database
   - Update `config/config.php` with your database credentials:
     ```php
     define('DB_HOST', 'localhost');
     define('DB_NAME', 'bug_report_cms');
     define('DB_USER', 'your_username');
     define('DB_PASS', 'your_password');
     ```

3. **Set Up Database Schema**
   - Import the `sql/setup.sql` file directly into your database
   - Or run the SQL commands manually in your database client

4. **Configure Web Server**
   - Point your web server to the project directory
   - Ensure proper file permissions (755 for directories, 644 for files)
   - Configure URL rewriting if needed

5. **Access the Application**
   - Navigate to `http://localhost/bug-report-cms` (or your configured project URL)
   - Ensure you're using the standard HTTP port (80) without specifying a port number
   - Login with default admin credentials:
     - Username: `admin`
     - Password: `password123`

## 🔑 Demo Credentials

After installation, you can log in with these default accounts:

| Role | Username | Password | Description |
|------|----------|----------|-------------|
| **Admin** | `admin` | `password123` | Full system access and control |
| **Tester** | `john_tester` | `password123` | Bug management and assignment access |
| **User** | `jane_dev` | `password123` | Basic user access for bug reporting |
| **QA Tester** | `mike_qa` | `password123` | Testing and bug verification access |

**⚠️ Important Security Note**: 
- Change these default passwords immediately after first login
- These credentials are for demonstration purposes only
- Use strong, unique passwords in production environments
- Consider implementing password policies for your organization

### **Configuration Options**
- Modify `config/config.php` for custom settings
- Adjust session timeout and security settings
- Customize application name and branding
- Configure email settings (if implementing notifications)

## 📖 Usage

### **Getting Started**
1. **Login**: Access the system with your credentials
2. **Dashboard**: View overview of bugs and system statistics
3. **Create Bug**: Use the "Report Bug" button to create new bug reports
4. **Manage Bugs**: View, edit, and update bug status as needed
5. **User Management**: Administrators can manage users and roles

### **Bug Report Workflow**
1. **Report**: User creates a bug report with detailed information
2. **Assign**: Tester or admin assigns the bug to appropriate developer
3. **Track**: Monitor progress through status updates
4. **Resolve**: Mark bugs as resolved when fixed
5. **Close**: Close resolved bugs after verification

### **Best Practices**
- Provide detailed bug descriptions
- Include steps to reproduce
- Specify environment details
- Use appropriate severity and priority levels
- Update bug status regularly
- Communicate with team members

## 🎯 Intended Use

### **Primary Use Cases**
- **Software Development Teams**: Track bugs during development cycles
- **QA Teams**: Manage testing processes and bug documentation
- **Project Managers**: Monitor project progress and issue resolution
- **Support Teams**: Document and track user-reported issues
- **Open Source Projects**: Community-driven bug tracking

### **Industries**
- Software development companies
- Web development agencies
- IT departments
- Educational institutions
- Research organizations
- Any organization requiring issue tracking

### **Project Types**
- Web applications
- Mobile apps
- Desktop software
- API development
- System integration projects
- Quality assurance processes

## 📄 License

**License for RiverTheme**

RiverTheme makes this project available for demo, instructional, and personal use. You can ask for or buy a license from [RiverTheme.com](https://RiverTheme.com) if you want a pro website, sophisticated features, or expert setup and assistance. A Pro license is needed for production deployments, customizations, and commercial use.

**Disclaimer**

The free version is offered "as is" with no warranty and might not function on all devices or browsers. It might also have some coding or security flaws. For additional information or to get a Pro license, please get in touch with [RiverTheme.com](https://RiverTheme.com).
