<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * @param  \Illuminate\Http\Request  $request
     * @return array<string, mixed>
     */
    public function toArray($request)
    {
        $viewer = $request->user();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'employee_code' => $this->employee_code,
            'department' => $this->department,
            'designation' => $this->designation,
            'role' => $this->role,
            'role_label' => $this->role_label,
            'is_active' => (bool) $this->is_active,
            'manager_id' => $this->manager_id,
            'manager' => $this->whenLoaded('manager', function () {
                return $this->manager ? new EmployeeResource($this->manager) : null;
            }),
            'can_manage' => $viewer ? $viewer->canManageUser($this->resource) : false,
            'created_at' => optional($this->created_at)->toJSON(),
        ];
    }
}
