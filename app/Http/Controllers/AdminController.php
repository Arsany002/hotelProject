<?php

namespace App\Http\Controllers;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use App\Models\Room;


use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function index() {
        if(Auth::id()){
            if(Auth::user()->role=='user'){
                return view ('home.index');
            }
            else if(Auth::user()->role=='admin'){
                return view ('admin.index');
            }
            else {
                return redirect()->route('register');
            }
        }

    }
  
    public function create_room() {
        return view('admin.create_room');
    }
    public function add_room(Request $request){


        $request->validate([
            'room_title' => 'required|string|max:255',
            'room_type'  => 'required|string',
            'wifi'       => 'required|string',
            'image'      => 'nullable|image|mimes:jpeg,png,jpg,gif|max:8192', // 2MB Max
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
}
