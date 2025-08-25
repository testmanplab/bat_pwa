<?php
namespace App;
date_default_timezone_set('Asia/Dhaka');
require_once "vendor.php";

use PDO;
use PDOException;
use App\Vendor;

class Item
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }
    public function check_item($id)
    {
        $sql = "SELECT COUNT(*) as count FROM vendor_items WHERE id = :id AND is_active = '1'";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'] > 0;
    }
    public function activate($id, $updated_by)
    {
        $sql = "SELECT vendor_id FROM vendor_items WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($result) {
            $vendor_id = $result['vendor_id'];
            $sql = "SELECT is_active FROM vendors WHERE id = :vendor_id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindParam(':vendor_id', $vendor_id, PDO::PARAM_INT);
            $stmt->execute();
            $vendor_result = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($vendor_result && $vendor_result['is_active'] == '0') {
                return json_encode(['status' => 'error', 'message' => 'Vendor is inactive']);
            }
            $sql = "UPDATE vendor_items SET is_active = '1', updated_by = :updated_by WHERE id = :id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->bindParam(':updated_by', $updated_by);
            $stmt->execute();

            $sql = "UPDATE `seven_day_booking` SET is_active = '1', updated_by = :updated_by, update_date_time = :update_date_time WHERE vendor_id = :id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindParam(':id', $id);
            $stmt->bindParam(':updated_by', $updated_by);
            $stmt->bindParam(':update_date_time', $update_date_time);
            $stmt->execute();
            return json_encode(['status' => 'success', 'message' => 'Item activated successfully']);
        }
    }
    public function deactivate($id, $updated_by)
    {
        $update_date_time = date('Y-m-d H:i:s');
        $sql = "UPDATE vendor_items SET is_active = '0', updated_by = :updated_by WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->bindParam(':updated_by', $updated_by);
        $stmt->execute();

        $sql = "UPDATE `seven_day_booking` SET is_active = '0', updated_by = :updated_by, update_date_time = :update_date_time WHERE vendor_id = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':updated_by', $updated_by);
        $stmt->bindParam(':update_date_time', $update_date_time);
        $stmt->execute();

        return true;
    }
    public function listAll($day = null, $location = null)
    {
        if(!$day){
            $today_day = date('l');
        }
        else{
            $today_day = $day;
        }
        $vendor = new Vendor($this->pdo);
        $item_details = $vendor->vendor_mapping_by_day($today_day, $location);
        return $item_details;
    }
    public function list_all(){
        $sql = "SELECT * FROM vendor_items WHERE is_active = '1'";
        $stmt = $this->pdo->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    public function get_item($item_id)
    {
        $sql = "SELECT * FROM vendor_items WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':id', $item_id, PDO::PARAM_INT);
        $stmt->execute();        
        $item_data = $stmt->fetch(PDO::FETCH_ASSOC);
        return $item_data;
    }

    public function get_item_details($day, $location){
        $sql = "SELECT id, item_id, vendor_id FROM `seven_day_booking` WHERE day = :day AND location = :location AND is_active = '1'";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':day', $day, PDO::PARAM_STR);
        $stmt->bindParam(':location', $location, PDO::PARAM_STR);
        $stmt->execute();
        $res = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $full_data_all = array();
        if($res){
            foreach($res as $row){
                $full_data = array();
                $id = $full_data['id'] = $row['id'];
                $item_id = $full_data['item_id'] = $row['item_id'];
                $vendor_id = $full_data['vendor_id'] = $row['vendor_id'];
                $item_details = $this->get_item($item_id);
                $full_data['item_price'] = $item_details['item_price'];
                $full_data['item_name'] = $item_details['item_name'];
                $vendor = new vendor($this->pdo);
                $vendor_details = $vendor->get_vendor($vendor_id);
                $full_data['vendor_name'] = $vendor_details['name'];
                $full_data_all[] = $full_data;
            }
        }
        else{
            $full_data_all = array();
        }
        return $full_data_all;
    }
}
?>
