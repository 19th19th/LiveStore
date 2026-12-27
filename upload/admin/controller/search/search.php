<?php
// *	@source		See SOURCE.txt for source and other copyright.
// *	@license	GNU General Public License version 3; see LICENSE.txt

class ControllerSearchSearch extends Controller {
	public function index() {
		$this->load->language('search/search');

		$data['user_token'] = $this->session->data['user_token'];

		$data['search_catalog'] = $this->user->hasPermission('access', 'catalog/product') || $this->user->hasPermission('access', 'catalog/category') || $this->user->hasPermission('access', 'catalog/manufacturer');
		$data['search_customers'] = $this->user->hasPermission('access', 'customer/customer');
		$data['search_orders'] = $this->user->hasPermission('access', 'sale/order');

		if ($data['search_catalog']) {
			$data['search_option'] = 'catalog';
			$data['search_placeholder'] = $this->language->get('text_search_placeholder');
		} elseif ($data['search_customers']) {
			$data['search_option'] = 'customers';
			$data['search_placeholder'] = $this->language->get('text_customers_placeholder');
		} elseif ($data['search_orders']) {
			$data['search_option'] = 'orders';
			$data['search_placeholder'] = $this->language->get('text_orders_placeholder');
		} else {
			return '';
		}

		return $this->load->view('search/search', $data);
	}

    public function search() {
        $this->load->language('search/search');

        $json = array('result' => '');

        $this->response->addHeader('Content-Type: application/json');

        $search_option = isset($this->request->get['search-option']) ? $this->request->get['search-option'] : 'catalog';

        if (!$this->user->hasPermission('access', 'search/search') || !in_array($search_option, array('catalog', 'customers', 'orders'), true) || !isset($this->request->get['query']) || !is_string($this->request->get['query'])) {
            $this->response->setOutput(json_encode($json));

            return;
        }

        $_data['query'] = trim($this->request->get['query']);

        if (utf8_strlen($_data['query']) < ($search_option == 'orders' ? 1 : 2)) {
            $this->response->setOutput(json_encode($json));

            return;
        }

        $this->load->model('tool/image');
        $this->load->model('search/search');

        $data['user_token'] = $this->session->data['user_token'];

        switch ($search_option) {
            case 'catalog':
                $data['search_products'] = $this->user->hasPermission('access', 'catalog/product');

                if ($data['search_products']) {
                    // Get products
                    $data['products'] = $this->model_search_search->getProducts($_data);

                    foreach ($data['products'] as $key => $product) {
                        if (!empty($product['image'])) {
                            $data['products'][$key]['image'] = $this->model_tool_image->resize($product['image'], 30, 30);
                        } else {
                            $data['products'][$key]['image'] = $this->model_tool_image->resize('no_image.png', 30, 30);
                        }

                        $data['products'][$key]['url'] = $this->url->link('catalog/product/edit', 'user_token=' . $this->session->data['user_token'] . '&product_id=' . $product['product_id'], true);
                    }
                }

                $data['search_categories'] = $this->user->hasPermission('access', 'catalog/category');

                if ($data['search_categories']) {
                    // Get categories
                    $data['categories'] = $this->model_search_search->getCategories($_data);

                    foreach ($data['categories'] as $key => $category) {
                        if (!empty($category['image'])) {
                            $data['categories'][$key]['image'] = $this->model_tool_image->resize($category['image'], 30, 30);
                        } else {
                            $data['categories'][$key]['image'] = $this->model_tool_image->resize('no_image.png', 30, 30);
                        }

                        $data['categories'][$key]['url'] = $this->url->link('catalog/category/edit', 'user_token=' . $this->session->data['user_token'] . '&category_id=' . $category['category_id'], true);
                    }
                }

                $data['search_manufacturers'] = $this->user->hasPermission('access', 'catalog/manufacturer');

                if ($data['search_manufacturers']) {
                    // Get manufacturers
                    $data['manufacturers'] = $this->model_search_search->getManufacturers($_data);

                    foreach ($data['manufacturers'] as $key => $manufacturer) {
                        if (!empty($manufacturer['image'])) {
                            $data['manufacturers'][$key]['image'] = $this->model_tool_image->resize($manufacturer['image'], 30, 30);
                        } else {
                            $data['manufacturers'][$key]['image'] = $this->model_tool_image->resize('no_image.png', 30, 30);
                        }

                        $data['manufacturers'][$key]['url'] = $this->url->link('catalog/manufacturer/edit', 'user_token=' . $this->session->data['user_token'] . '&manufacturer_id=' . $manufacturer['manufacturer_id'], true);
                    }
                }

                if ($data['search_products'] || $data['search_categories'] || $data['search_manufacturers']) {
                    $json['result'] = $this->load->view('search/catalog_result', $data);
                }

                break;
            case 'customers':
                if (!$this->user->hasPermission('access', 'customer/customer')) {
                    break;
                }

                $data['customers'] = $this->model_search_search->getCustomers($_data);

                foreach ($data['customers'] as $key => $customer) {
                    $data['customers'][$key]['url'] = $this->url->link('customer/customer/edit', 'user_token=' . $this->session->data['user_token'] . '&customer_id=' . $customer['customer_id'], true);
                }

                $json['result'] = $this->load->view('search/customers_result', $data);
					
                break;
            case 'orders':
                if (!$this->user->hasPermission('access', 'sale/order')) {
                    break;
                }

                $data['orders'] = $this->model_search_search->getOrders($_data);

                foreach ($data['orders'] as $key => $order) {
                    $data['orders'][$key]['url'] = $this->url->link('sale/order/info', 'user_token=' . $this->session->data['user_token'] . '&order_id=' . $order['order_id'], true);
                }

                $json['result'] = $this->load->view('search/orders_result', $data);
                break;
            default:
                break;
        }
		
        $this->response->setOutput(json_encode($json));
    }
}