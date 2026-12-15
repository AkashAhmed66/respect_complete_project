<?php

namespace App\Exports;

use App\Models\HappyResponses;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use App\Models\User;
use App\Models\NotificationQueue;
use App\Models\SurveyResponse;
use Illuminate\Auth\Events\Attempting;

class TrainingExport implements FromCollection, WithHeadings, WithMapping, WithTitle, WithStyles, WithCustomStartCell
{

    protected $id, $type, $heading;

    public function __construct($id, $type, $heading)
    {
        $this->id = $id;
        $this->type = $type;
        $this->heading = $heading;
    }
    public function collection()
    {
        $users = User::where('factory_id', auth()->user()->factory_id)->whereNotIn('roleId', [4, 1])->get();
        foreach($users as $user){
            $attended = NotificationQueue::where('type', $this->type)->where('not_id', $this->id)->where('user_id', $user->id)->first();
            if($this->type == 'quiz'){
                $attended = null;
                $attended = SurveyResponse::where('survey_id', $this->id)->where('user_id', $user->id)->first();
            }
            if($this->type == 'happiness'){
                $attended = null;
                $attended = HappyResponses::where('survey_id', $this->id)->where('user_id', $user->id)->first();
            }
            if($attended){
                $user->status = 'Yes';
            }else{
                $user->status = 'No';
            }
        }
        return $users;
    }

    public function headings(): array
    {
        return [
            'Sl',            
            'Name',          
            'Email',         
            'Phone',         
            'Factory Name',  
            'Designation',   
            'Company Id',    
            'Department',    
            'Gender',        
            'Status'        
        ];
    }

    public function map($user): array
    {
        static $serialNumber = 0; 
        $serialNumber++; 
        return [
            $serialNumber,
            $user->name,
            $user->email,
            $user->phone,
            $user->factory_name,
            $user->designation,
            $user->companyId,
            $user->department,
            $user->gender,
            $user->status,
        ];
    }

    public function title(): string
    {
        return $this->heading; // Title for the sheet
    }

    // Specify the starting cell for the column headers
    public function startCell(): string
    {
        return 'A2'; // Start headers in the second row
    }

    public function styles(Worksheet $sheet)
    {
        // Add title in the first row
        $sheet->setCellValue('A1', $this->heading); // Title in cell A1

        // Merge cells for the title
        $sheet->mergeCells('A1:I1');

        // Set title style
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Set the column headers in the second row as bold
        $sheet->getStyle('A2:I2')->getFont()->setBold(true);
        
        // Optional: Set row height for title and headings
        $sheet->getRowDimension(1)->setRowHeight(20);
        $sheet->getRowDimension(2)->setRowHeight(18);
    }
}
