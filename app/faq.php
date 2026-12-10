<?php
declare(strict_types=1);
// Help Center content: the one place to add, edit or remove questions. help.php renders it as is.
// Each category has an id (used in links), a title, a short line and its questions: id => [question, answer].
// Answers are plain text; a blank line starts a new paragraph. Question ids must be unique across categories.
return [
    ['id' => 'start', 'title' => 'Getting started', 'intro' => 'What ARCHIspace is and how to begin.', 'questions' => [
        'what-is' => ['What is ARCHIspace?', "ARCHIspace helps you plan a building before construction. You upload your blueprints, an architect reviews them and replies with comments, and you can check your lot against flood, landslide and storm-surge maps."],
        'need-account' => ['Do I need an account?', "Not to try it. Use Upload blueprint on the home page for a free first check of one drawing and its lot location.\n\nFor the full assessment and an architect's review, create a free account with Register."],
        'how-start' => ['How do I get started?', "1. Select Register and fill in your details.\n2. Enter the 6-digit code we email you to verify your address.\n3. Log in and open Upload blueprints to send your plans.\n\nAn architect is then assigned to your upload and replies in its comments."],
        'free-check' => ['What does the free blueprint check show?', "It tells you whether your drawing is clear enough to review, and gives your lot an overall site risk (Low, Medium or High) with the hazards that reach it: flooding, landslide or storm surge.\n\nThe detailed numbers, suggested floor height, foundation advice and the architect's review are part of the full assessment."],
    ]],
    ['id' => 'account', 'title' => 'Account & sign-in', 'intro' => 'Registering, logging in and your details.', 'questions' => [
        'no-code' => ["I didn't get my verification code", "Check your spam or junk folder first. The code is valid for 15 minutes.\n\nIf it expired or never arrived, open Log in, then Resend code (or Get a verification code), and enter your email address to receive a new one."],
        'forgot-password' => ['I forgot my password', "On the Log in page, select Forgot password? and enter your email address. We send you a link to set a new password. The link works for one hour."],
        'password-rules' => ['What makes a valid password?', "Use at least 10 characters. A longer phrase that only you know is safest. You type it twice when registering or resetting, so we can catch typos."],
        'logged-out' => ['Why was I logged out?', "For your security, you are signed out after 30 minutes without activity, or 8 hours after you logged in. Just log in again; your uploads and comments are kept."],
        'edit-profile' => ['How do I change my name or phone number?', "Select your name in the top-right corner to open your profile, edit Personal information and select Save changes. Your name is what reviewers see on your uploads."],
    ]],
    ['id' => 'uploads', 'title' => 'Uploading blueprints', 'intro' => 'Sending your plans for review.', 'questions' => [
        'how-upload' => ['How do I upload my blueprints?', "Open Upload blueprints in the top menu, choose your files, give the upload a name, pick the building type and set the lot location, then select Upload. Your upload then appears in My uploads."],
        'file-types' => ['Which files can I upload, and how big?', "PNG, JPG or PDF. Up to 10 files at a time, 20 MB each, and 200 MB of storage in total for your account."],
        'good-scan' => ['How do I make my blueprint easy to read?', "Send the original PDF from the architect or drafting software if you have it. For a scan or photo, use at least 3000 pixels on the long side, shoot straight on in good light, and keep all dimensions and labels in the frame."],
        'lot-location' => ['Why do you ask for the lot location?', "The location is what we screen against the Project NOAH hazard maps. Search for the address, use your current location, or click the map to place the pin on your lot."],
    ]],
    ['id' => 'reviews', 'title' => 'Reviews & feedback', 'intro' => "Getting the architect's comments.", 'questions' => [
        'who-reviews' => ['Who reviews my blueprints?', "An architect on the ARCHIspace team is assigned to each upload. They read your plans and reply with comments and feedback."],
        'where-feedback' => ['Where do I see the feedback?', "Open Reports and feedback in the top menu, or open the upload in My uploads. Your dashboard also shows the latest feedback."],
        'ask-question' => ['Can I ask the architect a question?', "Yes. Open the upload in My uploads and write in its comments. The architect sees it with your files and replies there."],
        'how-long' => ['How long does a review take?', "It depends on how many plans are in the queue and how complex yours is. The status on your upload shows where it is, and new feedback appears on your dashboard."],
    ]],
    ['id' => 'site', 'title' => 'Site & hazard checks', 'intro' => 'Flood, landslide and storm-surge screening.', 'questions' => [
        'noah' => ['What is Project NOAH?', "Project NOAH is the Philippine government's hazard mapping program. Its maps show where flooding, landslides and storm surge are likely. ARCHIspace checks your lot and its surroundings against them."],
        'coverage' => ['My lot shows "Outside the mapped area"', "The hazard maps installed right now cover the Zamboanga City area. Lots elsewhere still get the blueprint check, and the full assessment explains how to get the local flood level."],
        'rating' => ['What do Low, Medium and High site risk mean?', "They summarize how strongly the mapped hazards reach your lot and the area around it. High means at least one hazard is significant there; plan for it early, for example with a raised floor or a suitable foundation."],
        'not-engineering' => ['Can I build based on this check alone?', "No. It is an early screening to help you plan. Before construction, have a licensed engineer confirm the flood level, soil and structure for your lot."],
    ]],
    ['id' => 'studio', 'title' => 'Design studio', 'intro' => 'For architects and reviewers using the studio.', 'questions' => [
        'studio-tour' => ['Where can I learn the studio?', "Select Quick guide on the right of the planning steps bar for a short tour of the tools."],
        'save-design' => ['How do I save a design?', "Select Save (or press Ctrl+S) to store it in My designs. Open saved designs from the Workspace menu. Your current work is also kept in this browser between visits."],
        'versions' => ['How do design versions work?', "Type a name under Design versions and select Save version to keep a copy of the current design. Pick a version and select Restore to go back to it; your design just before restoring is kept as a version too."],
        'share-roof' => ['How do I put several rooms under one roof?', "Select a room, then tick the rooms under Share roof with in the inspector. Ticked rooms get one roof that follows their outline, and their wall heights are matched."],
        'remove-wall' => ['How do I remove a wall between two rooms?', "Select one of the rooms and find Walls in the inspector. Each wall it shares with another room is listed; select Remove wall to open it up, or Restore wall to put it back. Walls are never removed automatically."],
        'export' => ['How do I export or print my plan?', "Use the Export menu: a project file (.json), an image of the current view (.png), or the readiness report, which you can print or save as PDF."],
    ]],
    ['id' => 'troubleshooting', 'title' => 'Troubleshooting', 'intro' => "When something doesn't work.", 'questions' => [
        'too-many' => ['It says "Too many attempts"', "To protect accounts, we limit how often some actions can be repeated. Wait a while (usually up to an hour) and try again."],
        'too-large' => ['My file is too large to upload', "Each file can be up to 20 MB. Export the PDF at a lower resolution, or save the scan as JPG instead of PNG. If your storage is full, ask us to remove old uploads."],
        'map-blank' => ["The map doesn't load", "Check your internet connection and reload the page. You can still type the latitude and longitude of your lot directly into the fields below the map."],
        'page-error' => ['A page shows an error or looks broken', "Reload the page, and make sure your browser is up to date. If it keeps happening, contact us with what you were doing and the time it happened."],
    ]],
    ['id' => 'privacy', 'title' => 'Privacy & data', 'intro' => 'What we keep and who sees it.', 'questions' => [
        'what-stored' => ['What information do you store about me?', "Your name, email, phone number, date of birth, a protected (hashed) form of your password, and whether your email is verified. Uploaded blueprints and their comments are stored on our server."],
        'who-sees' => ['Who can see my blueprints?', "Only you, the architect assigned to your upload, and ARCHIspace administrators."],
        'free-check-stored' => ['Is my free-check blueprint kept?', "No. The file is read once for the check and then deleted. Only the short summary is kept for your visit."],
    ]],
];
