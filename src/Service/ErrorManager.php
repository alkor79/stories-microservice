<?php
// src/Service/ErrorManager.php
namespace App\Service;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class ErrorManager extends AbstractController
{
    /**
     * Internal error code => HTTP status. Codes not listed fall back to 400.
     * The JSON body keeps the internal code, only the HTTP status line changes.
     */
    private const STATUS = [
        // 400: malformed JSON body
        451 => 400,

        // 422: missing or invalid field / nothing to change
        450 => 422, 452 => 422, 453 => 422, 454 => 422, 456 => 422, 459 => 422,
        461 => 422, 463 => 422, 464 => 422, 468 => 422, 476 => 422, 477 => 422,
        478 => 422, 481 => 422, 482 => 422, 484 => 422, 486 => 422,

        // 404: resource not found
        460 => 404, 470 => 404, 471 => 404,

        // 409: duplicate or state conflict
        457 => 409, 458 => 409, 462 => 409, 465 => 409, 466 => 409, 472 => 409,
        473 => 409, 474 => 409, 479 => 409, 480 => 409, 485 => 409,

        // 403: forbidden
        467 => 403, 475 => 403, 483 => 403,
    ];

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
                        464 => "Bad Formated Item (missing key or bad item_type)",
                        486 => "No Items added",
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
        return $this->json(['code' => $code, "error" => $error, "data" => $data], self::STATUS[$code] ?? 400);
    }

    /**
     * The body "code" stays 200 for every success so existing clients keep working;
     * only the HTTP status changes (e.g. 201 on creation).
     */
    public function ok($message ="Success", $data = [], int $status = 200){
        $response = ['code'=> 200, 'Message'=> $message];

        if(is_Array($data) && !empty($data)){
            $response['data'] = $data;
        }
        return $this->json($response, $status);
    }

}