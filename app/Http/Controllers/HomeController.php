<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Room;
use App\Models\Booking;
use App\Models\Contact;
use App\Models\Gallery;

class HomeController extends Controller
{
        public function index() {
            $rooms=Room::all();
            $galleries=Gallery::all();
            return view ('home.index', ["rooms"=>$rooms, "galleries"=>$galleries]);
        }
    public function room_details($id)
    {
        $room = Room::findOrFail($id);
        if ($room) {
            return view('home.room_details', ["room" => $room]);
        }
        return redirect()->back()->with('error', 'Room asset record not found!');
    }
    public function add_booking(Request $request, $id)
    {
        // 1. Validate the form data
        $request->validate([
            'name' => 'required',
            'email' => 'required|email',
            'phone' => 'required',
            'startDate' => 'required|date|after_or_equal:today', // Prevents booking in the past
            'endDate' => 'required|date|after:startDate',      // Checkout must be after check-in
        ]);
        $isBooked = Booking::where('room_id', $id)
            ->where('start_date', '<', $request->endDate)
            ->where('end_date', '>', $request->startDate)
            ->where('status', '!=', 'rejected') // Ignore cancelled/rejected bookings
            ->exists();
        if ($isBooked) {
            return redirect()->back()->with('error', 'Sorry, this room is already booked for the selected dates. Please choose different dates or a different room.');
        }

        // 2. Create the Booking Record
        Booking::create([
            'room_id' => $id,
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'start_date' => $request->startDate,
            'end_date' => $request->endDate,
            // 'status' will default to 'pending' as per the migration
        ]);

        // 3. Return the user with a success confirmation
        return redirect()->back()->with('message', 'Booking Request Submitted Successfully! We will contact you shortly.');
    }
    public function submit_contact(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'email' => 'required|email',
            'phone' => 'required',
            'message' => 'required',
        ]);

        Contact::create([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'message' => $request->message,
        ]);

        return redirect()->back()->with('message', 'Your message has been sent successfully! We will get back to you soon.');
    }
}
