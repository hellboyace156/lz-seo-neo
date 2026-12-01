<?php
namespace HJL\AnswerReadySEO\Analysis;

defined( 'ABSPATH' ) || exit;

/**
 * Value object for a single analysis check.
 * status: good | ok | bad | na
 * evidence: G (Google-confirmed), B (best practice), E (experimental, weight 0)
 */
class CheckResult {
	public $id;
	public $group;
	public $status;
	public $weight;
	public $evidence;
	public $label;
	public $message;
	public $data;

	public function __construct( $id, $group, $status, $weight, $evidence, $label, $message, array $data = array() ) {
		$this->id       = $id;
		$this->group    = $group;
		$this->status   = $status;
		$this->weight   = $weight;
		$this->evidence = $evidence;
		$this->label    = $label;
		$this->message  = $message;
		$this->data     = $data;
	}

	public function to_array() {
		return array(
			'id'       => $this->id,
			'group'    => $this->group,
			'status'   => $this->status,
			'weight'   => $this->weight,
			'evidence' => $this->evidence,
			'label'    => $this->label,
			'message'  => $this->message,
			'data'     => $this->data,
		);
	}
}
