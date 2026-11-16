<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Unit;

class UnitController extends Controller
{
    public function show(){
        $data['page_title']="Unit";
        return view('pages.unit', $data);
    }

    function list(Request $request){
        $draw = $request->get('draw');
        $start = $request->get("start");
        $rowperpage = $request->get("length");
        $columnIndex_arr = $request->get('order');
        $columnName_arr = $request->get('columns');
        $order_arr = $request->get('order');
        $search_arr = $request->get('search');

        $columnIndex = $columnIndex_arr[0]['column'];
        $columnName = $columnName_arr[$columnIndex]['data'];
        $columnSortOrder = $order_arr[0]['dir'];
        $searchValue = $search_arr['value'];

        $totalRecords = Unit::select('count(*) as allcount')->count();
        $totalRecordswithFilter = Unit::select('count(*) as allcount')->where('stc_unit_title', 'like', '%' .$searchValue . '%')->count();

        $records = Unit::orderBy($columnName,$columnSortOrder)
        ->where('stc_unit.stc_unit_title', 'like', '%' .$searchValue . '%')
        ->select('stc_unit.*')
        ->skip($start)
        ->take($rowperpage)
        ->get();

        $data_arr = array();
        foreach($records as $record){
            $id = $record->stc_unit_id;
            $name = $record->stc_unit_title;
            $status = $record->stc_unit_status==1 ? 'Active' : 'In-active';

            $stc_unit_id = '<span id="display-'.$id.'">'.$id.'</span>';
            $stc_unit_title = '<span id="display-name'.$id.'">'.$name.'</span>';
            $stc_unit_status = '<span id="display-status'.$id.'">'.$status.'</span>';
            $actionData = '
                <a href="javascript:void(0)" class="btn btn-primary btn-sm edit-modal-btn" data-toggle="modal" data-target="#edit-modal" id="'.$id.'" ><i class="fas fa-edit" title="Edit"></i></a>
                <a href="javascript:void(0)" class="btn btn-danger btn-sm" data-toggle="modal" data-target="#delete-modal" onclick=$("#delete_id").val("'.$id.'")><i class="fas fa-trash" title="Delete"></i></a>
            ';
            $data_arr[] = array(
            "stc_unit_id" => $stc_unit_id,
            "stc_unit_title" => $stc_unit_title,
            "stc_unit_status" => $stc_unit_status,
            "actionData" => $actionData
            );
        }

        $response = array(
            "draw" => intval($draw),
            "iTotalRecords" => $totalRecords,
            "iTotalDisplayRecords" => $totalRecordswithFilter,
            "aaData" => $data_arr
        );

        echo json_encode($response);
        exit;
    }

    function create(Request $request){
        $request->merge([
            'name' => strtoupper(trim((string)$request->name))
        ]);
        $validatedData = $request->validate([
          'name' => 'required|unique:stc_unit,stc_unit_title'
        ]);

        $insert = [
            'stc_unit_title' => $request->name,
            'stc_unit_status'=> $request->status,
        ];
        $create = Unit::create($insert);
        if($create){
            return [
                'status'=>'ok',
                'success'=>true,
                'message'=>'Record saved succesfully!'
            ];
        }
        return [
            'status'=>'ok',
            'success'=>false,
            'message'=>'Record saved failed!'
        ];
    }

    function update(Request $request){
        $update = [
            'stc_unit_title' => strtoupper(trim((string)$request->name)),
            'stc_unit_status'=> $request->status,
        ];
        $edit = Unit::where('stc_unit_id', $request->id)->update($update);
        if($edit){
            return [
                'status'=>'ok',
                'success'=>true,
                'message'=>'Record updated succesfully!'
            ];
        }
        return [
            'status'=>'ok',
            'success'=>false,
            'message'=>'Record updated failed!'
        ];
    }

    function delete(Request $request){
        $delete = Unit::destroy($request->id);
        if($delete){
            return [
                'status'=>'ok',
                'success'=>true,
                'message'=>'Record deleted succesfully!'
            ];
        }
        return [
            'status'=>'ok',
            'success'=>false,
            'message'=>'Record deleted failed!'
        ];
    }

    function options(Request $request){
        $rows = Unit::where('stc_unit_status', 1)
            ->orderBy('stc_unit_title', 'asc')
            ->get(['stc_unit_id', 'stc_unit_title']);
        $out = [];
        foreach ($rows as $row) {
            $out[] = [
                'id' => $row->stc_unit_id,
                'title' => $row->stc_unit_title,
            ];
        }
        return response()->json($out);
    }
}
