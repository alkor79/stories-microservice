<?php
// src/Service/ErrorManager.php
namespace App\Service;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class ErrorManager extends AbstractController
{
    private array $errors = [ 
                        451 => "JSON Empty or badly formated" ,
                        452 => "ad_id empty or not integer" ,
                        453 => "user_id empty or not integer" ,
                        454 => "story_name empty" ,
                        455 => "phone empty" ,
                        456 => "mini_image empty",
                        457 => "Duplicate Phone ",
                        458 => "Duplicate Ad ID ",
                        459 => "storyid empty or not integer" ,
                        460 => "There no story with id: {id}",
                        461 => "Province Missing",
                        450 => "Nothing Changed",
                        462 => "Already Liked item ID {itemID} from IP {ip} ",
                        463 => "Bad Ip format or missing ip ",
                        464 => "No Items added",
                        464 => "Bad Formated Item (missing key or bad item_type)",
                        465 => "Story was rejected and a new story must be created ",
                        466 => "There are already {active} stories and you have added {new} stories",
                        467 => "Only Admins can change item status",
                        468 => "IP is mandatory",
                        470 => "Item Not Found or expired",
                        471 => "There is no story in this provice/city",
                        472 => "Story cannot be reactivated because story status is {statusname}({statuscode})",
                        473 => "Story <<{story_name}>> cannot be reativated because the story expiration is not in the allowed Interval ",
                        474 => "the selected story doesn't have enough active items to be reactivated",
                        475 => "Only Admins can access management",
                        476 => "Field (ad_url) cannot be null",
                        477 => "Field (story_category) cannot be null",
                        478 => "Field (phones) cannot be null and must have atleast one number",
                        479 => "Too Many active items in Story ",
                        480 => "Phone numbers Already Used -  {phones}",
                        481 => "Uploaded Media >>{link}<< doesn't match media type >>{type}<<",
                        483 => "Story does not belong to this User",
                        482 => "New item_link is missing",
                        484 => "user_id and ad_id fields are mandatory",
                        485 => "Story Cannot be suspended or reactivated",
                    ];

    public function addError(string $error): void
    {
        $this->errors[] = $error;
    }

    public function getErrors(): array
    {
        return $this->errors;
    }

    public function clearErrors(): void
    {
        $this->errors = [];
    }
    public function restError($code, $templateValues = [], $data= []){
        $error = $this->errors[$code];
        
        if(!empty($templateValues)){
             
            foreach($templateValues as $key => $value ){
                $error = str_replace("{".$key . "}", $value, $error);
            }
        }
        return $this->json(['code' => $code, "error" => $error, "data" => $data]);
    }
    
    public function ok($message ="Success", $data = []){
        $response = ['code'=> 200, 'Message'=> $message];

        if(is_Array($data) && !empty($data)){
            $response['data'] = $data;
        }
        return $this->json($response, 200);
    }

}