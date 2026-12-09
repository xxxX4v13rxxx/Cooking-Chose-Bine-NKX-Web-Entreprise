import { __ } from "@wordpress/i18n";
import { useBlockProps, InnerBlocks } from "@wordpress/block-editor";
import "./editor.scss";

export default function Edit() {
	return (
		<div {...useBlockProps()}>
			<InnerBlocks
				defaultBlock={{
					name: "core/group",
					attributes: { className: "swiper-slide" },
				}}
				directInsert={true}
				allowedBlocks={["core/group"]}
			/>
		</div>
	);
}
