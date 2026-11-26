-- Fictional demo data for local portfolio use. Do not treat these people or contact details as real.
-- The admin password is DemoAdmin!2026 and is intended only for APP_ENV=local.
-- This file inserts rows only when admins is empty. It does not update or delete existing rows.

SET TIME ZONE 'UTC';

DO $$
BEGIN
    IF EXISTS (SELECT 1 FROM admins) THEN
        RAISE EXCEPTION 'Seed skipped because admins already contains rows. No data was changed.';
    END IF;
END $$;

INSERT INTO admins (id, name, email, password_hash, role, is_active) VALUES
(1, 'Demo Administrator', 'admin@example.com', '$2y$10$3LgLw8kF5BRi6HbiEE1CxOggga0rB9InsdBjcSSus4tODxyV4AeD.', 'admin', 1);

INSERT INTO knowledge_categories (id, name, slug, description, sort_order, is_active) VALUES
(1, 'General Information', 'general-information', 'Who the studio is and how this demo works.', 1, 1),
(2, 'Products and Services', 'products-and-services', 'Services a customer can ask about.', 2, 1),
(3, 'Pricing', 'pricing', 'Published prices and what is not included.', 3, 1),
(4, 'Payments', 'payments', 'How customers can pay.', 4, 1),
(5, 'Bookings', 'bookings', 'How to request an appointment.', 5, 1),
(6, 'Delivery', 'delivery', 'Delivery coverage and timing.', 6, 1),
(7, 'Refunds', 'refunds', 'Return and cancellation rules.', 7, 1),
(8, 'Contact Information', 'contact-information', 'Public ways to reach the studio.', 8, 1);

INSERT INTO knowledge_articles (category_id, title, slug, content, article_type, is_active) VALUES
(1, 'About Lumen & Co.', 'about-lumen-and-co',
'Lumen & Co. is a fictional home styling studio created for this portfolio demo. The studio helps people plan a room, choose furnishings, and place custom orders. Visits are by appointment. The studio does not provide building, plumbing, or electrical work, and it does not offer emergency call-outs.',
'article', 1),
(2, 'Services overview', 'services-overview',
'Lumen & Co. offers a free 20-minute discovery call by video or phone, a styling consultation, and room styling packages. The styling consultation costs £120 and lasts about 75 minutes. Room styling packages start at £480 for one room and include a written plan and a sourcing list. Custom furniture and textile orders are available after a consultation. These are the services the studio offers. The studio does not provide building, plumbing, or electrical work.',
'article', 1),
(2, 'What services do you offer?', 'what-services-do-you-offer',
'The services on offer are a free 20-minute discovery call, a styling consultation at £120, and room styling packages from £480. Custom orders can be quoted after a consultation. The studio does not offer building, plumbing, electrical work, or emergency call-outs.',
'faq', 1),
(3, 'Pricing guide', 'pricing-guide',
'Published prices are limited to the following. The discovery call is free and lasts 20 minutes. The styling consultation is £120 for about 75 minutes, and that fee is credited toward a room package booked within 30 days. A room styling package starts at £480 for one room. Custom orders are quoted individually and require a 40 percent deposit before production. Prices include VAT. Travel outside the local area is quoted separately. No other prices are published.',
'article', 1),
(3, 'What are your prices?', 'what-are-your-prices',
'The published prices are: discovery call free, styling consultation £120, and room styling packages from £480. Custom work is quoted individually. A 40 percent deposit is required before a custom order goes into production. Prices include VAT. Do not add any price that is not listed here.',
'faq', 1),
(4, 'Payment methods', 'payment-methods',
'The studio accepts debit cards, credit cards, and bank transfer. Custom orders require a 40 percent deposit before production. The remaining balance is due before delivery or collection. The studio does not accept cash sent by post and does not accept cryptocurrency.',
'article', 1),
(5, 'How can I make a booking?', 'how-can-i-make-a-booking',
'To make a booking, send your name, email, phone number, preferred date, and the room you want help with. You can use the contact form in this chat. A person on the support team confirms the appointment. The chatbot cannot reserve a live calendar slot or promise that a particular stylist is available.',
'faq', 1),
(6, 'Delivery times', 'delivery-times',
'In-stock smaller items take 3 to 5 working days on the UK mainland. Made-to-order furniture takes 5 to 10 working days after the item is ready. The quote states the production time. The studio does not deliver outside the UK. Delivery charges are confirmed in the quote. There is no flat delivery fee published here.',
'article', 1),
(6, 'How long does delivery take?', 'how-long-does-delivery-take',
'Delivery of in-stock smaller items takes 3 to 5 working days on the UK mainland. Delivery of made-to-order furniture takes 5 to 10 working days after the item is ready. The studio does not deliver outside the UK, and the delivery charge is confirmed in the quote rather than as a flat fee.',
'faq', 1),
(7, 'Refund policy', 'refund-policy',
'Ready-made goods can be returned within 14 days if they are unused and in the original packaging. Custom orders cannot be refunded once production has started. The consultation fee is refunded when the appointment is cancelled at least 24 hours before it starts. Discovery calls are free. Approved refunds go back to the original payment method within 10 working days after the return is received.',
'article', 1),
(8, 'Contact information', 'contact-information',
'Customers can contact support by email at provencalisaac30@gmail.com or by WhatsApp at +233558478203. Hours are Monday to Friday, 09:00-17:30 UK time, and Saturday 10:00-14:00. The studio is closed on Sunday. An enquiry submitted in the chat is stored for an administrator. The support desk is notified by email and WhatsApp when those channels are configured. The form does not send an SMS.',
'article', 1),
(8, 'How can I contact support?', 'how-can-i-contact-support',
'Contact support by email at provencalisaac30@gmail.com or by WhatsApp at +233558478203 during Monday to Friday, 09:00-17:30 UK time, or Saturday 10:00-14:00. You can also submit the contact form in this chat. The form stores the enquiry for an administrator and notifies the support desk when email and WhatsApp delivery are configured.',
'faq', 1),
(1, 'Internal supplier notes', 'internal-supplier-notes',
'This inactive article is for the activation test only. Wholesale supplier reference DEMO-INTERNAL-77. Customers must not be shown this article.',
'article', 0);

INSERT INTO application_settings (setting_key, setting_value) VALUES
('business_name', 'Lumen & Co.'),
('assistant_name', 'AI Support Assistant'),
('welcome_message', 'Hello! Welcome to AI Support Assistant. I''m here to help answer your questions. What would you like to know today?'),
('support_email', 'provencalisaac30@gmail.com'),
('support_phone', '+233558478203'),
('business_hours', 'Monday to Friday, 09:00-17:30 UK time. Saturday 10:00-14:00. Closed Sunday.');

INSERT INTO customers (id, session_token, name, email, phone, created_at) VALUES
(1, 'a11ce001a11ce001a11ce001a11ce001a11ce001a11ce001a11ce001a11ce001', 'Jamie Okonkwo', 'jamie.okonkwo@example.com', '+44 7700 900111', CURRENT_TIMESTAMP - INTERVAL '12 days'),
(2, 'b22ce002b22ce002b22ce002b22ce002b22ce002b22ce002b22ce002b22ce002', 'Sam Patel', 'sam.patel@example.com', '+44 7700 900222', CURRENT_TIMESTAMP - INTERVAL '4 days'),
(3, 'c33ce003c33ce003c33ce003c33ce003c33ce003c33ce003c33ce003c33ce003', 'Riley Chen', 'riley.chen@example.com', '+44 7700 900333', CURRENT_TIMESTAMP - INTERVAL '1 day');

INSERT INTO conversations (id, customer_id, title, status, created_at, updated_at) VALUES
(1, 1, 'What services do you offer?', 'closed', CURRENT_TIMESTAMP - INTERVAL '12 days', CURRENT_TIMESTAMP - INTERVAL '12 days'),
(2, 1, 'What are your prices?', 'closed', CURRENT_TIMESTAMP - INTERVAL '6 days', CURRENT_TIMESTAMP - INTERVAL '6 days'),
(3, 2, 'How long does delivery take?', 'closed', CURRENT_TIMESTAMP - INTERVAL '3 days', CURRENT_TIMESTAMP - INTERVAL '3 days'),
(4, 3, 'Can I book a named stylist?', 'open', CURRENT_TIMESTAMP - INTERVAL '1 day', CURRENT_TIMESTAMP - INTERVAL '1 day');

INSERT INTO messages (conversation_id, sender, content, response_mode, is_unanswered, suggest_human, created_at) VALUES
(1, 'assistant', 'Hello! Welcome to AI Support Assistant. I''m here to help answer your questions. What would you like to know today?', 'system', 0, 0, CURRENT_TIMESTAMP - INTERVAL '12 days'),
(1, 'customer', 'What services do you offer?', 'system', 0, 0, CURRENT_TIMESTAMP - INTERVAL '12 days'),
(1, 'assistant', 'The studio offers a free 20-minute discovery call, a styling consultation at £120, and room styling packages from £480.', 'development', 0, 0, CURRENT_TIMESTAMP - INTERVAL '12 days'),
(2, 'assistant', 'Hello! Welcome to AI Support Assistant. I''m here to help answer your questions. What would you like to know today?', 'system', 0, 0, CURRENT_TIMESTAMP - INTERVAL '6 days'),
(2, 'customer', 'What are your prices?', 'system', 0, 0, CURRENT_TIMESTAMP - INTERVAL '6 days'),
(2, 'assistant', 'The discovery call is free, the styling consultation is £120, and room styling packages start at £480.', 'development', 0, 0, CURRENT_TIMESTAMP - INTERVAL '6 days'),
(3, 'assistant', 'Hello! Welcome to AI Support Assistant. I''m here to help answer your questions. What would you like to know today?', 'system', 0, 0, CURRENT_TIMESTAMP - INTERVAL '3 days'),
(3, 'customer', 'How long does delivery take?', 'system', 0, 0, CURRENT_TIMESTAMP - INTERVAL '3 days'),
(3, 'assistant', 'In-stock smaller items take 3 to 5 working days on the UK mainland. Made-to-order furniture takes 5 to 10 working days after the item is ready.', 'development', 0, 0, CURRENT_TIMESTAMP - INTERVAL '3 days'),
(4, 'assistant', 'Hello! Welcome to AI Support Assistant. I''m here to help answer your questions. What would you like to know today?', 'system', 0, 0, CURRENT_TIMESTAMP - INTERVAL '1 day'),
(4, 'customer', 'Can I book stylist Jordan for next Tuesday?', 'system', 0, 0, CURRENT_TIMESTAMP - INTERVAL '1 day'),
(4, 'assistant', 'I do not have stylist schedules in the knowledge base, so I cannot confirm that booking.', 'development', 1, 1, CURRENT_TIMESTAMP - INTERVAL '1 day');

INSERT INTO support_enquiries (customer_id, conversation_id, name, email, phone, enquiry, status, admin_notes, created_at) VALUES
(3, 4, 'Riley Chen', 'riley.chen@example.com', '+44 7700 900333', 'Please ask a person whether any stylist is free next Tuesday afternoon for a living room consultation.', 'new', NULL, CURRENT_TIMESTAMP - INTERVAL '1 day'),
(2, 3, 'Sam Patel', 'sam.patel@example.com', '+44 7700 900222', 'I need a person to confirm the delivery charge for a made-to-order chair to Manchester.', 'in_progress', 'Demo note: waiting for a quote. No message has been sent to the customer.', CURRENT_TIMESTAMP - INTERVAL '3 days'),
(1, 2, 'Jamie Okonkwo', 'jamie.okonkwo@example.com', '+44 7700 900111', 'I would like a person to explain whether the consultation fee can be credited to a package.', 'resolved', 'Demo note: resolved from the published pricing article. No email was sent.', CURRENT_TIMESTAMP - INTERVAL '6 days'),
(1, NULL, 'Jamie Okonkwo', 'jamie.okonkwo@example.com', '+44 7700 900111', 'This older demo enquiry was closed after the customer said they no longer needed help.', 'closed', 'Demo note: closed without sending email or SMS.', CURRENT_TIMESTAMP - INTERVAL '10 days');

INSERT INTO activity_logs (admin_id, action, description, ip_address)
SELECT 1, 'seed.install', 'Demo knowledge base and sample records were installed.', NULL
WHERE NOT EXISTS (SELECT 1 FROM activity_logs WHERE action = 'seed.install');

SELECT setval(pg_get_serial_sequence('admins', 'id'), (SELECT MAX(id) FROM admins));
SELECT setval(pg_get_serial_sequence('customers', 'id'), (SELECT MAX(id) FROM customers));
SELECT setval(pg_get_serial_sequence('knowledge_categories', 'id'), (SELECT MAX(id) FROM knowledge_categories));
SELECT setval(pg_get_serial_sequence('knowledge_articles', 'id'), (SELECT MAX(id) FROM knowledge_articles));
SELECT setval(pg_get_serial_sequence('conversations', 'id'), (SELECT MAX(id) FROM conversations));
SELECT setval(pg_get_serial_sequence('messages', 'id'), (SELECT MAX(id) FROM messages));
SELECT setval(pg_get_serial_sequence('support_enquiries', 'id'), (SELECT MAX(id) FROM support_enquiries));
SELECT setval(pg_get_serial_sequence('application_settings', 'id'), (SELECT MAX(id) FROM application_settings));
SELECT setval(pg_get_serial_sequence('activity_logs', 'id'), (SELECT COALESCE(MAX(id), 1) FROM activity_logs));
