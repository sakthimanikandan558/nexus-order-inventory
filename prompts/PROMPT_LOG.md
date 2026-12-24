# NEXUS — AI Prompt Log
- **Project:** NEXUS – Order & Inventory Management System

---

## Prompt 001 — Requirement Analysis

Buddy, this is the PDF for the task.

I understand the core logic of the task, but we need to carefully analyze the requirements and development approach.
Please analyze this PDF and give me your thoughts and plan.

---

## Prompt 002 — Architecture and Development Approach

Okay, buddy. I have fully understood this.

I have a few questions:

1. Why do we need APIs? If we build the frontend using Laravel, do we still need APIs? I don't understand that part.
2. How should we handle development? 

---

## Prompt 003 — Project Goals and Development Roadmap

Yes. This is good for me. With this approach, I can understand a lot more.

Please list the phases we are going to follow and explain our project goal and flow in simple terms.

---

## Prompt 004 — Phase 1: Project Setup and Configuration

I'll give you prompts phase by phase.

We can proceed to Phase 1. I want to build this project using the latest versions of our tools.

Our product name is NEXUS – Order & Inventory Management System.

First, we need to Create a Laravel project ,Configure the PostgreSQL database ,Configure Tailwind CSS and Alpine.js ,Configure API routes ,Configure the database queue and log mailer.

---

## Prompt 005 — GitHub Setup and Prompt Documentation

The project setup is done, and everything is working fine. Please guide me through creating a public repository and committing this initial project setup.

---

## Prompt 006 — Phase 2: Database Design and Eloquent Relationships

Now, let's proceed to Phase 2.

We are going to set up the database tables, models, and relationships for our project.

As discussed, let's create the following tables:
Products,Customers,Orders,Order Items

Please provide:
1. Artisan commands to create the migrations, models, factories, and seeders.
2. Complete migration code for all four tables.
3. Models with the required relationships.
4. Factories and seeders to populate the database with sample data.
5. Any additional tables or relationships that may be necessary for our project.

We also need to configure a low-stock threshold. For now, let's manage it through the .env file.

Please provide the complete code and implementation details for Phase 2.

---

## Prompt 007 — Phase 3: End-to-End API Development

All good. Now, in Phase 3, we are going to handle end-to-end API development.

I'll list our three screens, and we are going to implement APIs for them based on our requirements.
1. Order Creation Screen
2. Order History Screen
3. Inventory Management Screen
Implement APIs for the above modules.

Also, when an order is created, use a Job to send a confirmation email to the customer. Implement that logic as well.

For API development, we are going to follow a dedicated Service approach. I want the controllers to be thin.

So, create Form Requests for data validation and API Resources for responses. Implement the business logic in Services.

Also, maintain a proper response structure throughout the application.

Give me the complete code for this phase.

Also, provide a Postman collection for testing these APIs.

---

## Prompt 008 — Order History API Clarification

I have tested all the APIs using Postman locally, and everything is working fine. I have also run the PHPUnit tests for these APIs, and all test cases have passed.
Before moving on to the UI part, I have one doubt. Why do we need two endpoints for order history?
/orders/history and get('/orders')

---

## Prompt 009 — Phase 4: UI Development and API Integration

Everything looks good to me. We can now proceed with Phase 4: UI Development.
Please make sure pagination is handled properly.

---

## Prompt 010 — Phase 5: UI Bug Fixes

The UI and functionality look good.

A few minor changes are needed:
1. In the Inventory Management screen, add appropriate icons to the respective cards.
2. In the Create New Order screen, the border around the incrementer text field in the added order items doesn't look good. Please remove it.
Also, I have one suggestion to discuss: Should we add a global loading screen while pages are loading, or is it better to leave it as it is?

---

## Prompt 011 — Phase 6: Testing

I have tested the UI, and everything is working fine. All screens and functionalities are working as expected.
Now, we need to write PHPUnit tests to cover all scenarios, including edge cases such as insufficient stock.

---

## Prompt 012 — Documentation planning

Need to prepare the following documentation for the final submission:
1. Write a professional README.
2. Document the installation instructions.
3. Document the API endpoints.
4. Document the assumptions and technical decisions.