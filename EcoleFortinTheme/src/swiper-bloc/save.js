import { useBlockProps, InnerBlocks } from "@wordpress/block-editor";

export default function save() {
	return (
		<div {...useBlockProps.save()}>
			<div class="swiper-button-prev"></div>
			<div class="swiper">
				<div class="swiper-wrapper">
					<InnerBlocks.Content />
				</div>
			</div>
			<div class="swiper-button-next"></div>
		</div>
	);
}
