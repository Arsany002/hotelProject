<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Contact;
use App\Models\Gallery;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use App\Models\Room;
use App\Notifications\SendEmailNotification;


use Illuminate\Http\Request;
use Illuminate\Notifications\Notification;

class AdminController extends Controller
{
    public function index() {
        if(Auth::id()){
            if(Auth::user()->role=='user'){
                $rooms=Room::all();
                $galleries=Gallery::all();
                return view ('home.index', ["rooms"=>$rooms, "galleries"=>$galleries]);
            }
            else if(Auth::user()->role=='admin'){
                return view ('admin.index');
            }
            else {
                return redirect()->route('register');
            }
        }

    }
    public function home() {
        $rooms=Room::all();
        $galleries=Gallery::all();

        return view('home.index', ["rooms"=>$rooms, "galleries"=>$galleries]);
    }
  
    public function create_room() {
        return view('admin.create_room');
    }
    public function add_room(Request $request){


        $request->validate([
            'room_title' => 'required|string|max:255',
            'room_type'  => 'required|string',
            'wifi'       => 'required|string',
            'image'      => 'nullable|image|mimes:jpeg,png,jpg,gif|max:8192', 
        ]);

        // 2. Initialize Data Array
        $data = [
            "room_title"  => $request->room_title,
            "description" => $request->description,
            "wifi"        => $request->wifi,
            "room_type"   => $request->room_type, // Fixed the 'romm_type' typo here!
        ];

        // 3. Media Asset Binary Processing Node
        if ($request->hasFile('image')) {
            $image = $request->file('image');
            // Generate a distinct timestamp signature hash filename
            $imageName = rand(1,1000). "_" .time() . '.' . $image->extension();
            // Shift it safely out of temporary storage to your public asset path
            $image->move(public_path('images'), $imageName);
            // Save the correct file path string to the database array
            $data['image'] = 'images/' . $imageName;
        }

        // 4. Secure Mass Assignment Execution Block
         Room::create($data);

        return redirect()->back()->with('message', 'Room asset record stored cleanly within database matrix!');
    }
    public function view_room(){
        $rooms=Room::all();
     
        return view('admin.view_room',["rooms"=>$rooms]);

    }
    public function show_room($id){
        $room=Room::findOrFail($id);
        if($room){
            return view('admin.show_room',["room"=>$room]);
        }
        return redirect()->back()->with('error', 'Room asset record not found!');
    }
    public function delete_room($id){
        $room=Room::findOrFail($id);
        if($room){
            $room->delete();
            return redirect()->back()->with('message', 'Room asset record deleted successfully!');
        }
        return redirect()->back()->with('error', 'Room asset record not found!');
    }
    public function edit_room($id){
        $room=Room::findOrFail($id);
        if($room){
            return view('admin.edit_room',["room"=>$room]);
        }
        return redirect()->back()->with('error', 'Room asset record not found!');
    }
    public function update_room(Request $request,$id){
        $room=Room::findOrFail($id);
        if($room){
            $request->validate([
                'room_title' => 'required|string|max:255',
                'room_type'  => 'required|string',
                'wifi'       => 'required|string',
                'image'      => 'nullable|image|mimes:jpeg,png,jpg,gif|max:8192', 
            ]);
    
            $data = [
                "room_title"  => $request->room_title,
                "description" => $request->description,
                "wifi"        => $request->wifi,
                "room_type"   => $request->room_type, // Fixed the 'romm_type' typo here!
            ];
    
            if ($request->hasFile('image')) {
                $image = $request->file('image');
                $imageName = rand(1,1000). "_" .time() . '.' . $image->extension();
                $image->move(public_path('images'), $imageName);
                $data['image'] = 'images/' . $imageName;
            }
    
            $room->update($data);
    
            return redirect()->back()->with('message', 'Room asset record updated successfully!');
        }
        return redirect()->back()->with('error', 'Room asset record not found!');
    }
    public function room_details($id){
        $room=Room::findOrFail($id);
        if($room){
            return view('home.room_details',["room"=>$room]);
        }
        return redirect()->back()->with('error', 'Room asset record not found!');
    }
    public function bookings(){
        $bookings=Booking::all();
        return view('admin.bookings',["bookings"=>$bookings]);
    }
    public function delete_booking($id){
        $booking=Booking::findOrFail($id);
        if($booking){
            $booking->delete();
            return redirect()->back()->with('message', 'Booking record deleted successfully!');
        }
        return redirect()->back()->with('error', 'Booking record not found!');
    }
    public function approve_booking($id){
        $booking=Booking::findOrFail($id);
        if($booking){
            $booking->update(['status' => 'approved']);
            return redirect()->back()->with('message', 'Booking request approved successfully!');
        }
        return redirect()->back()->with('error', 'Booking record not found!');
    }
    public function reject_booking($id){
        $booking=Booking::findOrFail($id);
        if($booking){
            $booking->update(['status' => 'rejected']);
            return redirect()->back()->with('message', 'Booking request rejected successfully!');
        }
        return redirect()->back()->with('error', 'Booking record not found!');
    }
    public function galleries(){
        $galleries=Gallery::all();
        return view('admin.galleries',["galleries"=>$galleries]);
    }
    public function add_gallery(Request $request){
        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg,gif|max:8192', 
        ]);

        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $imageName = rand(1,1000). "_" .time() . '.' . $image->extension();
            $image->move(public_path('gallery'), $imageName);
            Gallery::create(['image' => 'gallery/' . $imageName]);
        }

        return redirect()->back()->with('message', 'Gallery image added successfully!');
    }
    public function delete_gallery($id){
        $gallery=Gallery::findOrFail($id);
        if($gallery){
            $gallery->delete();
            return redirect()->back()->with('message', 'Gallery image deleted successfully!');  
        }
        return redirect()->back()->with('error', 'Gallery image not found!');
    }
    public function messages(){
        $contacts=Contact::all();
        return view('admin.messages',["contacts"=>$contacts]);
    }
    public function send_email($id){
        $contact=Contact::findOrFail($id);
        if($contact){
            return view('admin.send_email',["contact"=>$contact]);
        }
        return redirect()->back()->with('error', 'Contact message not found!');
    }
    public function mail(Request $request, $id){
        $contact=Contact::findOrFail($id);
        if($contact){
            $request->validate([
                    'subject' => 'required|string|max:255',
                    'greeting' => 'required|string|max:255',
                    'body' => 'required|string',
                    'action_text' => 'required|string|max:255',
                    'action_url' => 'required|url',
                    'end_line' => 'required|string|max:255'

                ]);
            $details = [
                'subject' => $request->subject,
                'greeting' => $request->greeting,
                'body' => $request->message,
                'action_text' => $request->action_text,
                'action_url' => $request->action_url,
                'end_line' => $request->end_line
            ];

            $contact->notify(new SendEmailNotification($details));
            return redirect()->back()->with('message', 'Email sent successfully!');
        }
        return redirect()->back()->with('error', 'Contact message not found!');
    }
    
}
