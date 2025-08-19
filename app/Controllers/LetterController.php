<?php

namespace App\Controllers;

use App\Models\LetterModel;
use App\Models\UserModel;
use App\Models\UserLogModel;
use App\Models\LocationModel;
use App\Models\LetterTrackModel;
use CodeIgniter\Controller;
use TCPDF;  // Add this line at the top along with other imports

class LetterController extends Controller
{
    public function store()
    {
        try {
            $letterModel = new LetterModel();
            $userLogModel = new UserLogModel(); // Load UserLogModel
            $userEmail = session()->get('email');
            $userModel = new UserModel();
            $locationModel = new LocationModel(); // Load the LocationModel

            // Fetch user information
            $user = $userModel->where('email', $userEmail)->first();
            $userType = $user['user_type'];  // Assuming the 'user_type' field stores the user role
            $accountStatus = $user['account_status'];  // Check the account status
            $locationId = $user['location_id']; // Assuming the location_id field is in the user table

            // Fetch the location name from the locations table using the location_id
            $location = $locationModel->find($locationId); // Get the location details

            // If location doesn't exist
            if (!$location) {
                return redirect()->back()->with('error', 'Location not found.');
            }

            // Validate officer type and active status
            if ($userType === 'Officer' && $accountStatus === 'active') {
                if (!$this->request->getPost('letter_in')) {
                    return redirect()->back()->with('error', 'You must confirm the letter is in.');
                }
            }

            $referenceNumber = mt_rand(10000, 99999);

            // Get the letter type from the radio button
            $letterType = $this->request->getPost('letter_type');
            $letterStatus = $letterType === 'Letter In' ? 'Letter In' : 'Added'; // Set the status based on the letter type

            $data = [
                'title' => $this->request->getPost('title'),
                'sender_address' => $this->request->getPost('sender_address'),
                'receiver_address' => $this->request->getPost('receiver_address'),
                'reference_number' => $referenceNumber,
                'letter_status' => $letterStatus, // Add the letter status
                'location' => $location['location_name'], // Use the location name from the locations table
            ];

            // Insert letter data into the letters table and retrieve the inserted ID
            $letterModel->insert($data);
            $letterId = $letterModel->getInsertID();

            // Log user email and letter ID into the user_log table
            $userLogData = [
                'user_email' => $userEmail,
                'letter_id' => $letterId, // Use the retrieved letter ID
                'timestamp' => date('Y-m-d H:i:s'), // Current timestamp
            ];
            $userLogModel->insert($userLogData);

            return view('addLetter', [
                'userType' => $userType, // Pass userType to the view
                'accountStatus' => $accountStatus, // Pass accountStatus to the view
                'location' => $location['location_name'], // Pass the location to the view
            ]);
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'An error occurred while saving the letter. Please try again.');
        }
    }

    public function trackLetter($referenceNumber)
    {
        try {
            // Initialize the models
            $letterModel = new LetterModel();
            $letterTrackModel = new LetterTrackModel();
            $locationModel = new LocationModel();

            // Fetch the letter by its reference number
            $letter = $letterModel->where('reference_number', $referenceNumber)->first();

            if (!$letter) {
                return redirect()->back()->with('error', 'Letter not found.');
            }

            // Fetch tracking information for the letter
            $trackingData = $letterTrackModel->where('letter_ref_num', $referenceNumber)->findAll();

            if (empty($trackingData)) {
                return redirect()->back()->with('error', 'No tracking data found for this letter.');
            }

            // Fetch location details for each tracking entry
            foreach ($trackingData as &$track) {
                $location = $locationModel->find($track['location_id']);
                $track['location_name'] = $location ? $location['location_name'] : 'Unknown';
            }

            return view('trackLetter', [
                'letter' => $letter,
                'trackingData' => $trackingData,
            ]);
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'An error occurred while tracking the letter. Please try again.');
        }
    }

    public function updateForm()
    {
        // Fetch the current session
        $session = session();

        // Check if the user is logged in
        if (!$session->has('email')) {
            return redirect()->to('/login')->with('error', 'Please log in to access this page.');
        }

        // Retrieve user type from session
        $userType = $session->get('user_type');

        // Check if the user is of type 'officer'
        if ($userType === 'officer') {
            // Logic for displaying the update letter form
            return view('updateLetter');
        } else {
            // Redirect non-officer users to a 'not permitted' page
            return view('notPermitted');
        }
    }

    public function updateLetter()
    {
        try {
            // Initialize the models
            $letterModel = new LetterModel();
            $userLogModel = new UserLogModel(); // Load UserLogModel
            $locationModel = new LocationModel(); // Load LocationModel to fetch user location
            $letterTrackModel = new LetterTrackModel(); // Load LetterTrackModel to update letter_location table

            // Retrieve the reference number and letter type from the form input
            $referenceNumber = $this->request->getPost('reference_number');
            $letterType = $this->request->getPost('letter_type');

            // Validate that the letter exists in the database
            $existingLetter = $letterModel->where('reference_number', $referenceNumber)->first();

            if (!$existingLetter) {
                // Redirect back with an error if the reference number is not found
                return redirect()->back()->with('error', 'Invalid Reference Number. Letter not found.');
            }

            // Fetch the logged-in user's email and location_id
            $userEmail = session()->get('email');
            $userModel = new UserModel();
            $user = $userModel->where('email', $userEmail)->first();
            $locationId = $user['location_id']; // Get the location_id from the user's session or database

            // Fetch the location name from the locations table using the location_id
            $location = $locationModel->find($locationId);

            // If location is not found, redirect with an error
            if (!$location) {
                return redirect()->back()->with('error', 'User location not found.');
            }

            // Update the letter's status and add location_name based on user's location_id
            $updateData = [
                'letter_status' => $letterType,
                'location_name' => $location['location_name'], // Send the location name from the location table
                'location_id' => $locationId, // Set location_id to the user's location_id
            ];

            if ($letterType === "Finished") {
                $updateData['completed_at'] = date('Y-m-d H:i:s'); // Save completion timestamp
            }

            // Update the letter status in the letter table
            if ($letterModel->update($existingLetter['id'], $updateData)) {
                // Insert user activity into the user log
                $userLogData = [
                    'user_email' => $userEmail,
                    'letter_id' => $existingLetter['id'], // Use the letter ID
                    'timestamp' => date('Y-m-d H:i:s'), // Current timestamp
                    'location' => $location['location_name'], // Log the user's location
                ];
                $userLogModel->insert($userLogData); // Log the action

                // Add a new row in the letter_location table (LetterTrackModel)
                $letterTrackData = [
                    'letter_ref_num' => $referenceNumber, // Use the reference number
                    'location_id' => $locationId, // Use the location_id from the user
                    'letter_status' => $letterType, // Update the status
                ];

                // Insert the new record into the letter_location table
                $letterTrackModel->insert($letterTrackData);

                // Redirect back with a success message if the update succeeds
                return redirect()->to('/updateLetter')->with('success', 'Letter status updated successfully.');
            }

            // Redirect back with an error message if the update fails
            return redirect()->back()->with('error', 'Failed to update letter status. Please try again.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'An error occurred while updating the letter. Please try again.');
        }
    }

    public function list()
    {
        try {
            // Load the models
            $letterModel = new LetterModel();
            $userLogModel = new UserLogModel();
            $locationModel = new LocationModel();
    
            // Fetch the logged-in user's email
            $userEmail = session()->get('email');
    
            // Fetch letter IDs associated with the user from the user_log table
            $userLogEntries = $userLogModel->where('user_email', $userEmail)->findAll();
    
            // Debug: Log the userLogEntries
            log_message('debug', 'User Log Entries: ' . json_encode($userLogEntries));
    
            if (empty($userLogEntries)) {
                // No associated letters found, return an empty list
                return view('letterList', [
                    'letters' => [],
                ]);
            }
    
            // Extract letter IDs from the user log entries
            $letterIds = array_column($userLogEntries, 'letter_id');
    
            // Fetch letters with location information using the extracted IDs
            $letters = $letterModel->select('letters.*, locations.location_name')
                                   ->join('locations', 'letters.location_id = locations.id', 'left')
                                   ->whereIn('letters.id', $letterIds)
                                   ->orderBy('letters.id', 'DESC')
                                   ->findAll();
    
            // Debug: Log the fetched letters
            log_message('debug', 'Fetched Letters: ' . json_encode($letters));
    
            // Pass the letters to the view
            return view('letterList', [
                'letters' => $letters,
            ]);
        } catch (\Exception $e) {
            // Log error message
            log_message('error', 'Error fetching tracking details: ' . $e->getMessage());
    
            return redirect()->back()->with('error', 'An error occurred while fetching the letter list. Please try again.');
        }
    }

    public function editLetter($id)
{
    // Load models
    $letterModel = new LetterModel();
    $userModel = new UserModel();

    // Fetch letter details
    $letter = $letterModel->find($id);

    // If the letter is not found, redirect to letter list with an error message
    if (!$letter) {
        return redirect()->to('/letterList')->with('error', 'Letter not found');
    }

    // Fetch logged-in user information
    $userEmail = session()->get('email');
    $user = $userModel->where('email', $userEmail)->first();

    // If the user is not found, redirect to the login page
    if (!$user) {
        return redirect()->to('/login')->with('error', 'User not found. Please log in.');
    }

    // If everything is okay, pass the letter data to the view
    return view('letterEdit', ['letter' => $letter]);
}

public function updateLetterField()
{
    $letterModel = new LetterModel();

    // Get JSON data from request
    $json = $this->request->getJSON();

    if (!$json || !isset($json->reference_number) || !isset($json->field) || !isset($json->value)) {
        return $this->response->setJSON(['success' => false, 'error' => 'Invalid data.']);
    }

    // Extract values from JSON
    $referenceNumber = $json->reference_number;
    $field = $json->field;
    $newValue = $json->value;

    // Check if the letter exists
    $letter = $letterModel->where('reference_number', $referenceNumber)->first();

    if (!$letter) {
        return $this->response->setJSON(['success' => false, 'error' => 'Letter not found.']);
    }

    // Allowed fields to update
    $allowedFields = ['title', 'sender_address', 'receiver_address'];

    if (!in_array($field, $allowedFields)) {
        return $this->response->setJSON(['success' => false, 'error' => 'Invalid field.']);
    }

    // Update the field in the database
    $updateData = [$field => $newValue];

    if ($letterModel->update($letter['id'], $updateData)) {
        return $this->response->setJSON(['success' => true, 'message' => 'Updated successfully.']);
    } else {
        return $this->response->setJSON(['success' => false, 'error' => 'Failed to update.']);
    }
}

    
    public function authlist()
{
    // Check if the user is logged in
    if (!session()->has('email')) {
        return redirect()->to('/login')->with('error', 'Please login to access this page');
    }

    $letterModel = new LetterModel();

    // Get the logged-in user's location ID from the session
    $userLocationId = session()->get('location_id');

    // Check if a search query is present
    $query = $this->request->getGet('query');

    // Retrieve letters only if they match the user's location ID
    if (!empty($query)) {
        // Perform a search with location filtering
        $letters = $letterModel->where('location_id', $userLocationId)
                               ->groupStart() // Start grouping conditions
                                   ->like('title', $query)
                                   ->orLike('sender_address', $query)
                               ->groupEnd() // End grouping conditions
                               ->findAll();
    } else {
        // Retrieve all letters for the user's location
        $letters = $letterModel->where('location_id', $userLocationId)->findAll();
    }

    // Pass data to the view
    return view('auth', [
        'letters' => $letters,
        'query' => $query, // Send the search query back to maintain the search field value
    ]);
}

    
    public function search()
{
    // Check if the user is logged in
    if (!session()->has('email')) {
        return redirect()->to('/login')->with('error', 'Please login to access this page');
    }

    $letterModel = new LetterModel();

    // Get the search query
    $query = $this->request->getGet('query');

    // Search for letters based on title or sender_address if a query exists
    if (!empty($query)) {
        $letters = $letterModel->like('title', $query)
                               ->orLike('sender_address', $query)
                               ->findAll();
    } else {
        // If no query, retrieve all letters
        $letters = $letterModel->findAll();
    }

    // Return the view with the search results
    return view('auth', [
        'letters' => $letters,
        'query' => $query,
    ]);
}

public function downloadPdf()
{
    try {
        // Load the LetterModel
        $letterModel = new LetterModel();

        // Fetch all letters from the database
        $letters = $letterModel->findAll();  // Fetch all letters from the database

        // If no letters are found, set a default message
        if (empty($letters)) {
            $letters = [['title' => 'No letters available']];
        }

        // Initialize TCPDF object
        $pdf = new \TCPDF();

        // Set document information
        $pdf->SetCreator(PDF_CREATOR);
        $pdf->SetAuthor('Your Application');
        $pdf->SetTitle('Letter List');
        $pdf->SetSubject('Generated Letter List PDF');
        
        // Add a page
        $pdf->AddPage();

        // Set font
        $pdf->SetFont('helvetica', '', 12);

        // Add title
        $pdf->Cell(0, 10, 'Letter List', 0, 1, 'C');

        // Output the list of letters
        foreach ($letters as $letter) {
            $pdf->Cell(0, 10, 'Title: ' . $letter['title'], 0, 1, 'L');
        }

        // Set the correct headers for browser to handle the PDF
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="letters.pdf"');
        
        // Output the PDF document to the browser
        $pdf->Output('letters.pdf', 'I');
    } catch (\Exception $e) {
        return redirect()->back()->with('error', 'An error occurred while generating the PDF. Please try again.');
    }
}
    public function track($reference_number)
    {
        // Load the models
        $letterModel = new LetterModel();
        $letterTrackModel = new LetterTrackModel();

        // Get the letter details using the reference number
        $letter = $letterModel->where('reference_number', $reference_number)->first();

        if (!$letter) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Letter not found');
        }

        // Get the tracking details for the letter with location name using join
        $trackingDetails = $letterTrackModel->select('letter_location.*, locations.location_name')
                                            ->join('locations', 'locations.id = letter_location.location_id', 'left')
                                            ->where('letter_location.letter_ref_num', $reference_number)
                                            ->findAll();

        // Pass the data to the view
        return view('letter_tracking', [
            'letter' => $letter,
            'trackingDetails' => $trackingDetails
        ]);
    }

    
}
