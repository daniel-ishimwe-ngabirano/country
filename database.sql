-- Create database
CREATE DATABASE IF NOT EXISTS ind_cooperative;
USE ind_cooperative;

-- Users table
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    email VARCHAR(100) UNIQUE NOT NULL, 
    password VARCHAR(255) NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    phone VARCHAR(20),
    role ENUM('chief', 'member', 'receiver') DEFAULT 'member',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Teams table
CREATE TABLE teams (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    chief_id INT NOT NULL,
    receiver_id INT,
    deposit_amount DECIMAL(10,2) NOT NULL,
    frequency ENUM('daily', 'weekly', 'monthly') NOT NULL,
    duration_weeks INT NOT NULL,
    total_members INT DEFAULT 0,
    status ENUM('active', 'completed', 'cancelled') DEFAULT 'active',
    start_date DATE,
    end_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (chief_id) REFERENCES users(id),
    FOREIGN KEY (receiver_id) REFERENCES users(id)
);

-- Team members table
CREATE TABLE team_members (
    id INT PRIMARY KEY AUTO_INCREMENT,
    team_id INT NOT NULL,
    user_id INT NOT NULL,
    joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (team_id) REFERENCES teams(id),
    FOREIGN KEY (user_id) REFERENCES users(id),
    UNIQUE KEY unique_member (team_id, user_id)
);

-- Deposits table
CREATE TABLE deposits (
    id INT PRIMARY KEY AUTO_INCREMENT,
    team_id INT NOT NULL,
    user_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    deposit_date DATE NOT NULL,
    due_date DATE NOT NULL,
    status ENUM('paid', 'pending', 'missed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (team_id) REFERENCES teams(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Payments table
CREATE TABLE payments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    team_id INT NOT NULL,
    receiver_id INT NOT NULL,
    member_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_date DATE,
    status ENUM('pending', 'completed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (team_id) REFERENCES teams(id),
    FOREIGN KEY (receiver_id) REFERENCES users(id),
    FOREIGN KEY (member_id) REFERENCES users(id)
);

-- Invitations table
CREATE TABLE invitations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    team_id INT NOT NULL,
    email VARCHAR(100) NOT NULL,
    token VARCHAR(64) UNIQUE NOT NULL,
    inviter_id INT NOT NULL,
    status ENUM('pending', 'accepted', 'expired', 'cancelled', 'already_member') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at DATETIME NOT NULL,
    accepted_at DATETIME NULL,
    FOREIGN KEY (team_id) REFERENCES teams(id),
    FOREIGN KEY (inviter_id) REFERENCES users(id),
    INDEX idx_token (token),
    INDEX idx_email (email)
);

-- Indexes for performance
CREATE INDEX idx_deposits_team_user ON deposits(team_id, user_id);
CREATE INDEX idx_deposits_status ON deposits(status);
CREATE INDEX idx_team_members_team ON team_members(team_id);
CREATE INDEX idx_team_members_user ON team_members(user_id);
CREATE INDEX idx_teams_status ON teams(status);
CREATE INDEX idx_teams_chief ON teams(chief_id);

-- Insert sample data
INSERT INTO users (email, password, first_name, last_name, phone, role) VALUES
('chief@example.com', '$2y$10$YourHashedPasswordHere', 'John', 'Chief', '+1234567890', 'chief'),
('member@example.com', '$2y$10$YourHashedPasswordHere', 'Jane', 'Member', '+1234567891', 'member'),
('receiver@example.com', '$2y$10$YourHashedPasswordHere', 'Bob', 'Receiver', '+1234567892', 'receiver');

-- Insert sample team
INSERT INTO teams (name, chief_id, receiver_id, deposit_amount, frequency, duration_weeks, start_date, end_date) VALUES
('Savings Group 1', 1, 3, 100.00, 'weekly', 12, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 12 WEEK));

-- Add members to team
INSERT INTO team_members (team_id, user_id) VALUES (1, 1), (1, 2);

-- Insert sample deposit
INSERT INTO deposits (team_id, user_id, amount, deposit_date, due_date, status) VALUES
(1, 2, 100.00, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 WEEK), 'paid');


-- --project structure overview--
-- ├────ind ind_cooperative
-- |
-- ├────config
-- |      ├── database.sql
-- |
-- ├── css
-- |   ├────style.css
-- |
-- ├────includes
-- |   ├────auth.php
-- |   ├────functions.php
-- |
-- |
-- ├────ajax_invite.php
-- ├────cash_approvals.php
-- ├────create_team.php
-- ├────dashboard.php
-- ├────database.sql
-- ├────index.php
-- ├────invites.php
-- ├────join.php
-- ├────login.php
-- ├────logout.php
-- ├────member_deposit.php
-- ├────receiver_dashboard.php
-- ├────register.php
-- ├────team_details.php

