<?php

namespace Modules\SmartCRM\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Modules\SmartCRM\Models\FollowUp;
use App\User;
use App\Contact;


class SmartCRMController extends Controller
{
    /**
     * Display a listing of the resource.
     * @return Response
     */
    public function index(Request $request)
    {
        $business_id = $request->session()->get('user.business_id');

        $customers = Contact::customersCompanyDropdown($business_id, false, false, FollowUp::viewOwnCustomersOnly());
        $users = User::forDropdown($business_id);
        $status = FollowUp::keyValueMap(FollowUp::STATUS);
        $priorities = FollowUp::keyValueMap(FollowUp::PRIORITIES);
        $channel = FollowUp::keyValueMap(FollowUp::CHANNEL);

        //  $allCustomer = Contact::where('business_id', $business_id)
        // ->where('type', 'customer')
        // ->active()
        // ->count();

        $allCustomer = count($customers);

        $openStatus = FollowUp::where('status', 'open')
        ->when(FollowUp::viewOwnCustomersOnly(), function($query){
            $query->where('assigned_to', auth()->user()->id);
        })->count();
        $inProcessStatus = FollowUp::where('status', 'in_process')
        ->when(FollowUp::viewOwnCustomersOnly(), function($query){
            $query->where('assigned_to', auth()->user()->id);
        })->count();
        $closedStatus = FollowUp::where('status', 'closed')
        ->when(FollowUp::viewOwnCustomersOnly(), function($query){
            $query->where('assigned_to', auth()->user()->id);
        })->count();

        // return view('dashboard.cashier_Index', compact('customers', 'allCustomer', 'openStatus', 'inProcessStatus', 'closedStatus', 'users', 'status', 'priorities', 'channel'));
        return view('smartcrm::dashboard', compact('customers', 'allCustomer', 'openStatus', 'inProcessStatus', 'closedStatus', 'users', 'status', 'priorities', 'channel'));
    }

    /**
     * Show the form for creating a new resource.
     * @return Response
     */
    public function create()
    {
        return view('smartcrm::create');
    }

    /**
     * Store a newly created resource in storage.
     * @param Request $request
     * @return Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Show the specified resource.
     * @param int $id
     * @return Response
     */
    public function show($id)
    {
        return view('smartcrm::show');
    }

    /**
     * Show the form for editing the specified resource.
     * @param int $id
     * @return Response
     */
    public function edit($id)
    {
        return view('smartcrm::edit');
    }

    /**
     * Update the specified resource in storage.
     * @param Request $request
     * @param int $id
     * @return Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     * @param int $id
     * @return Response
     */
    public function destroy($id)
    {
        //
    }
}
