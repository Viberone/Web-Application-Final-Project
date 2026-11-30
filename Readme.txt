NOTES APPLICATION
=================

Project
-------
This is a web-based notes application built with PHP, MySQL, Bootstrap,
jQuery, Docker, and the Google Gemini API.


Main Features
-------------
- User registration, login, activation, logout, password recovery, and password change
- Create, edit, auto-save, delete, pin, and search notes
- Organize notes with labels
- Add and download attachments
- Set custom profile avatar
- Set font size, note color, and theme preferences
- Lock notes with a password
- Share notes with other users and control read-only or editable access
- Generate an AI summary for the current note
- Ask AI questions across unlocked notes
- View source notes used by an AI answer
- Restrict AI and embedding access to locked and private note content


Requirements
------------
- Docker Desktop
- Internet connection for the first build and for Gemini AI features
- A modern web browser


Running the Project
-------------------
1. Open Docker Desktop and wait until Docker Engine is running.
2. Open a terminal in the project root directory.
3. Run:

   docker-compose up -d

4. Wait for the containers to finish starting.
5. Open the application:

   http://localhost:8080

Useful addresses:

   http://localhost:8080              Notes application
   http://localhost:8080/admin/db.php Database connection test
   http://localhost:8888              phpMyAdmin


Database Access
---------------
phpMyAdmin:

   Server: mysql-server
   Username: root
   Password: root

MySQL application settings:

   Host: mysql-server
   Database: note_management
   Username: root
   Password: root
   Port inside Docker: 3306
   External port: 3399

Database initialization files are stored in:

   mysql/sql/

Persistent MySQL data is stored in:

   mysql/data/


Gemini AI Setup
---------------
The AI configuration is stored in:

   www/includes/ai-config.php

Add a valid Gemini API key to this file before using AI summary or
AI question answering. Keep the key private and do not publish it.
The file also contains the configured text generation and embedding models.

Google Gemini is used for:

- Summarizing a single note
- Embedding note content for semantic search
- Embedding an Ask AI question
- Generating answers from the most relevant unlocked notes

Locked notes and note content belonging to other users are excluded from
AI indexing and AI answers.


How to Use AI
-------------
1. Log in to the application.
2. Create and save at least one unlocked note.
3. Open "Ask AI" in the navigation bar.
4. Enter a question and select Ask.
5. The application indexes changed unlocked notes, finds relevant notes,
   and sends those notes as context to Gemini.
6. The answer is displayed with links to its source notes.

To summarize one note:

1. Open or create a note.
2. Wait until the note is saved.
3. Select "Summarize" in the AI summary section.


Project Structure
-----------------
www/
   Main PHP application source code

www/api/
   JSON API endpoints

www/includes/
   Shared authentication, database, mail, access, AI, and layout helpers

www/images/
   Application images

www/uploads/
   Uploaded note files and avatars

main.js
   Application JavaScript

style.css
   Application CSS

mysql/sql/
   SQL initialization files

mysql/data/
   Persistent database files

docker-compose.yml
   Docker container configuration


Stopping the Project
--------------------
From the project root directory, run:

   docker-compose down

To start it again, run:

   docker-compose up -d


Restoring a Clean Environment
-----------------------------
1. Stop the containers:

   docker-compose down

2. Remove Docker containers and images if a complete rebuild is required.
3. Start the project again:

   docker-compose up -d

Warning: mysql/data contains local database content. Back it up before
removing or resetting it.


Submitting the Project
----------------------
Before submission:

1. Open http://localhost:8888 in a browser.
2. Export the note_management database as db.sql.
3. Save db.sql in mysql/sql/.
4. Remove unnecessary personal, attachment, and database runtime data.
5. Do not include real API keys or passwords in submitted source files.

