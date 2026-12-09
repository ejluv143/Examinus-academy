<?php

/*
 * "Software Development Subjects – Evaluation Rubrics": four separate rubrics, each graded out of 100%.
 * The criteria and deliverables live here; a super admin switches each rubric on or off (project_rubrics table).
 * Source: Project Development Rubrics And Documentation (PDF from the school).
 */
return [
    'database' => [
        'name' => 'Database Design and Development',
        'summary' => 'Evaluates the ability to design, implement, manage, secure and optimize a relational or non-relational database.',
        'criteria' => [
            ['label' => 'ERD accuracy and completeness', 'weight' => 15],
            ['label' => 'Database Normalization and Elimination of Data Redundancies', 'weight' => 10],
            ['label' => 'Table Structure, Primary Keys, and Foreign Keys', 'weight' => 15],
            ['label' => 'Relationships and Referential Integrity', 'weight' => 15],
            ['label' => 'Data Validation and Database Constraints', 'weight' => 10],
            ['label' => 'Database Security and Access Control', 'weight' => 10],
            ['label' => 'SQL Queries, optimization, and database performance', 'weight' => 10],
            ['label' => 'Database backup and documentation', 'weight' => 15],
        ],
        'deliverables' => [
            'Entity-Relationship Diagram (ERD)', 'Database schema and structure', 'Data dictionary', 'SQL scripts or migration files',
            'Implemented database with sample records', 'Database relationships and constraints', 'Evidence of database security and backup procedures',
        ],
    ],
    'api' => [
        'name' => 'API Development and Integration',
        'summary' => 'Evaluates the design, security, documentation and integration of the project’s API.',
        'criteria' => [
            ['label' => 'API Endpoint and consistency', 'weight' => 15],
            ['label' => 'Proper use of HTTP methods and status codes', 'weight' => 10],
            ['label' => 'Request and Response data structure', 'weight' => 10],
            ['label' => 'Authentication and Authorization', 'weight' => 15],
            ['label' => 'Input Validation and Error Handling', 'weight' => 15],
            ['label' => 'API Security and Vulnerability Protection', 'weight' => 15],
            ['label' => 'API Documentation', 'weight' => 10],
            ['label' => 'Database and External System Integration', 'weight' => 10],
        ],
        'deliverables' => [
            'API endpoint documentation', 'Working API implementation', 'Postman collection or equivalent', 'Authentication and authorization implementation',
            'API request and response samples', 'API testing results', 'Database integration demonstration', 'API documentation',
        ],
    ],
    'architecture' => [
        'name' => 'System Architecture and Design',
        'summary' => 'Evaluates the architecture, modeling and technical documentation of the system.',
        'criteria' => [
            ['label' => 'System Architecture Diagram and Completeness', 'weight' => 15],
            ['label' => 'Appropriate Architectural Pattern and Technology Selection', 'weight' => 15],
            ['label' => 'System modularity and separation of concerns', 'weight' => 15],
            ['label' => 'Scalability and Performance considerations', 'weight' => 10],
            ['label' => 'Security Architecture and Data Protection', 'weight' => 15],
            ['label' => 'Maintainability and Extensibility', 'weight' => 10],
            ['label' => 'System Workflow and Process Diagrams', 'weight' => 10],
            ['label' => 'Technical Documentation and Design specifications', 'weight' => 10],
        ],
        'deliverables' => [
            'System architecture diagram', 'Use Case Diagram', 'Data Flow Diagram (DFD)', 'Activity Diagram', 'Sequence Diagram',
            'System workflow diagrams', 'Architectural design specifications', 'Technical documentation',
        ],
    ],
    'application' => [
        'name' => 'User Interface and Application Development (Web or Mobile)',
        'summary' => 'Evaluates the planning, interface, functionality, testing and deployment of the web or mobile application.',
        'criteria' => [
            ['label' => 'Application Planning And Requirements Analysis', 'weight' => 10],
            ['label' => 'UI/UX Design and User Experience', 'weight' => 10],
            ['label' => 'Web and Mobile Front-end Development', 'weight' => 25],
            ['label' => 'Application Functionality and Feature Completeness', 'weight' => 15],
            ['label' => 'Emerging Technologies and Innovation', 'weight' => 10],
            ['label' => 'API Integration and Application Connectivity', 'weight' => 10],
            ['label' => 'Application Testing and Debugging', 'weight' => 5],
            ['label' => 'Application Security and Performance Optimization', 'weight' => 5],
            // The PDF leaves this weight blank; the other eight add up to 90, so it is 10 to make the rubric 100%.
            ['label' => 'Deployment, Documentation, and Presentation', 'weight' => 10],
        ],
        'deliverables' => [
            'UI/UX wireframes and prototypes', 'Web application interface', 'Mobile application interface', 'Responsive web application',
            'Functional mobile application', 'Screenshots of developed applications', 'APK/AAB or equivalent mobile application build',
            'API integration demonstration', 'Application testing results', 'Deployment documentation',
        ],
    ],
];
