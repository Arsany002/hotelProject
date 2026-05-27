<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\RoomResource;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;

class RoomController extends Controller
{
    public function index() {
        $rooms = RoomResource::collection(Room::all());
        $data = [
            'msg' => 'Rooms retrieved successfully',
            'status' => 200,
            'data' => $rooms
        ];
        return response()->json($data);
    }
    public function show($id) {
        $room = Room::find($id);
        if ($room) {
            $data = [
                'msg' => 'Room retrieved successfully',
                'status' => 200,
                'data' => new RoomResource($room)
            ];
            return response()->json($data);
        } else {
            return response()->json([
                'msg' => 'Room not found',
                'status' => 404,
                'data' => null
            ], 404);
        }
    }
    public function delete($id) {
        $room = Room::find($id);
        if ($room) {
            $imagePath = public_path($room->image);
            if (File::exists($imagePath)) {
                File::delete($imagePath);
            }
            $room->delete();
            return response()->json([
                'msg' => 'Room deleted successfully',
                'status' => 200,
                'data' => null
            ]);
        } else {
            return response()->json([
                'msg' => 'Room not found',
                'status' => 404,
                'data' => null
            ], 404);
        }
        
    }
    public function add(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'room_title' => 'required|string|max:255',
            'room_type'  => 'required|string',
            'wifi'       => 'required|string',
            'image'      => 'nullable|image|mimes:jpeg,png,jpg,gif|max:8192',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'msg' => 'Validation failed',
                    'status' => 422,
                    'errors' => $validator->errors()
                ], 422);
            }
            if($request->hasFile('image')) {
            $image = $request->file('image');
            $imageName = rand(1,1000). "_" .time() . '.' . $image->extension();
            $image->move(public_path('images'), $imageName);
            
        } else {
            $imageName = null;
        }
        $room = Room::create([
            'room_title' => $request->room_title,
            'description' => $request->description,
            'wifi' => $request->wifi,
            'room_type' => $request->room_type,
            'image' => $imageName ? 'images/' . $imageName : null,
        ]);
        return response()->json([
            'msg' => 'Room added successfully',
            'status' => 201,
            'data' => new RoomResource($room)
        ], 201);
    }
    public function update(Request $request, $id) {
        $room = Room::find($id);
        if (!$room) {
            return response()->json([
                'msg' => 'Room not found',
                'status' => 404,
                'data' => null
            ], 404);
        }
        $validator = Validator::make($request->all(), [
            'room_title' => 'required|string|max:255',
            'room_type'  => 'required|string',
            'wifi'       => 'required|string',
            'image'      => 'nullable|image|mimes:jpeg,png,jpg,gif|max:8192',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'msg' => 'Validation failed',
                'status' => 422,
                'errors' => $validator->errors()
            ], 422);
        }
        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $imageName = rand(1,1000). "_" .time() . '.' . $image->extension();
            $image->move(public_path('images'), $imageName);
            if ($room->image) {
                $oldImagePath = public_path($room->image);
                if (File::exists($oldImagePath)) {
                    File::delete($oldImagePath);
                }
            }
            $room->update([
                'room_title' => $request->room_title,
                'description' => $request->description,
                'wifi' => $request->wifi,
                'room_type' => $request->room_type,
                'image' => 'images/' . $imageName,
            ]);
        } else {
            $room->update([
                'room_title' => $request->room_title,
                'description' => $request->description,
                'wifi' => $request->wifi,
                'room_type' => $request->room_type,
            ]);
        }
        return response()->json([
            'msg' => 'Room updated successfully',
            'status' => 200,
            'data' => new RoomResource($room)
        ]);
    }
}
