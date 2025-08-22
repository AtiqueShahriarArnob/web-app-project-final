# GymFit Hub - Fitness Management System

A comprehensive fitness management platform with **Full Admin Control Panel** for complete website management. The Admin is the **Master Controller** of the entire system with complete authority over users, workouts, challenges, exercises, and all platform features.

## Features

## 🎛️ **Admin Control Panel - Full Website Controller**

The **Admin** is the **Master Controller** of the entire GymFit Hub system with complete authority over every aspect of the platform.

### **🔴 Admin Authority Levels**
- **SUPER ADMIN**: Complete system control, user management, security settings
- **ADMIN**: User management, content creation, system monitoring  
- **MODERATOR**: Content management, user support, limited access

### **🎛️ Complete System Control**

#### 1. User Management (`/public/admin/users.php`)
- **Complete User Control**: Create, edit, delete, suspend, and manage all user accounts
- **Role Management**: Assign user roles (user/admin/moderator)
- **Account Control**: Reset passwords, manage user status, view activity history
- **Bulk Operations**: Manage multiple users efficiently
- **Data Export**: Export user data and activity reports

#### 2. Workout Management (`/public/admin/workouts.php`)
- **Create Workout Plans**: Build comprehensive workout routines
- **Assign to Users**: Target specific users or make workouts public
- **Exercise Management**: Add multiple exercises with sets, reps, and weights
- **Difficulty Levels**: Set beginner, intermediate, or advanced difficulty
- **Edit & Delete**: Modify existing workouts or remove them
- **User Tracking**: See how many users are using each workout

#### 3. Challenge Management (`/public/admin/challenges.php`)
- **Create Challenges**: Set up fitness challenges with goals and timelines
- **Participant Management**: Add/remove users from challenges
- **Progress Tracking**: Monitor challenge participation and completion
- **Active/Inactive Toggle**: Control challenge availability
- **Target Setting**: Define specific fitness goals (reps, distance, etc.)
- **Notifications**: Automatically notify users when added to challenges

#### 4. Exercise Library (`/public/admin/exercises.php`)
- **Exercise Database**: Comprehensive library of exercises
- **Muscle Group Organization**: Categorize by target muscle groups
- **Equipment Tracking**: Specify required equipment
- **Difficulty Levels**: Mark exercises by skill level
- **Media Support**: Add video and image URLs for demonstrations
- **Search & Filter**: Find exercises by name, muscle group, or difficulty

#### 5. Admin Dashboard (`/public/admin/index.php`)
- **Statistics Overview**: Real-time platform statistics
- **User Analytics**: Track active users and new registrations
- **Challenge Participation**: Monitor challenge engagement
- **Workout Usage**: See most popular workout plans
- **Recent Activity**: View latest platform activity
- **Quick Actions**: Direct access to common admin tasks

### User Features

#### 1. User Dashboard
- **Personal Progress**: Track workout completion and progress
- **Challenge Participation**: Join and track fitness challenges
- **Workout Plans**: Access assigned and public workout plans
- **Body Measurements**: Log and track physical measurements
- **Community**: Engage with other fitness enthusiasts

#### 2. Workout System
- **Exercise Library**: Browse exercises by muscle group and difficulty
- **Progress Logging**: Record workout performance
- **Custom Plans**: Create personal workout routines
- **Progress Charts**: Visualize fitness improvements

#### 3. Challenge System
- **Join Challenges**: Participate in admin-created fitness challenges
- **Progress Tracking**: Monitor challenge completion
- **Leaderboards**: Compare performance with other participants
- **Achievements**: Earn rewards for completing challenges

## Installation

1. **Database Setup**
   ```sql
   -- Import the database schema
   mysql -u username -p database_name < database/schema.sql
   ```

2. **Configuration**
   - Update `config/db.php` with your database credentials
   - Ensure proper file permissions for logs directory

3. **Default Admin Account**
   - Email: `admin@gymfithub.com`
   - Password: `admin123`

## File Structure

```
├── config/
│   └── db.php                 # Database configuration
├── database/
│   └── schema.sql             # Database schema
├── includes/
│   └── functions.php          # Core functions and utilities
├── public/
│   ├── admin/                 # Admin panel
│   │   ├── api/               # Admin API endpoints
│   │   │   ├── stats.php
│   │   │   ├── users.php
│   │   │   ├── recent_activity.php
│   │   │   ├── challenge_participants.php
│   │   │   └── dashboard_stats.php
│   │   ├── index.php          # Admin dashboard
│   │   ├── users.php          # User management
│   │   ├── workouts.php       # Workout management
│   │   ├── challenges.php     # Challenge management
│   │   └── exercises.php      # Exercise library
│   └── [user pages]           # User-facing pages
└── logs/                      # Application logs
```

## Admin Workflow

### 1. User Onboarding
1. Admin creates user account via User Management
2. User receives login credentials
3. Admin can assign specific workouts to new users
4. Admin can add users to relevant challenges

### 2. Workout Creation
1. Admin creates workout plan with exercises
2. Sets difficulty level and target audience
3. Assigns to specific users or makes public
4. Users can access and follow workout plans

### 3. Challenge Management
1. Admin creates fitness challenge with goals
2. Sets start/end dates and target metrics
3. Adds participants manually or allows self-join
4. Monitors progress and engagement

### 4. Exercise Management
1. Admin maintains exercise library
2. Adds new exercises with instructions
3. Categorizes by muscle group and difficulty
4. Provides media resources for proper form

## Security Features

- **CSRF Protection**: All forms include CSRF tokens
- **Role-Based Access**: Admin-only functions protected
- **Input Validation**: All user inputs sanitized
- **SQL Injection Prevention**: Prepared statements used
- **Session Management**: Secure session handling

## API Endpoints

### Admin APIs
- `GET /admin/api/stats.php` - Platform statistics
- `POST /admin/api/users.php` - User management operations
- `POST /admin/api/challenge_participants.php` - Challenge participant management
- `GET /admin/api/dashboard_stats.php` - Comprehensive dashboard data

## Database Schema

Key tables include:
- `users` - User accounts and profiles
- `workout_plans` - Workout routines
- `exercises` - Exercise library
- `workout_exercises` - Exercise assignments
- `challenges` - Fitness challenges
- `challenge_participants` - Challenge participation
- `progress_logs` - User progress tracking
- `body_measurements` - Physical measurements

## Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Test thoroughly
5. Submit a pull request

## License

This project is licensed under the MIT License.

## Support

For support and questions, please contact the development team or create an issue in the repository.
