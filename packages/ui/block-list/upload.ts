import {BlockField, BlockImage} from "./types";

/** Uses the upload of the field, otherwise keeps the image as data url */
export function uploadImage(field: BlockField, file: File): Promise<BlockImage>
{
    return field.upload ? field.upload(file) : readImage(file);
}

export function readImage(file: File): Promise<BlockImage>
{
    return new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onload = () => resolve({url: reader.result as string, name: file.name});
        reader.onerror = () => reject(reader.error);
        reader.readAsDataURL(file);
    });
}

export function imageFiles(files: FileList | File[] | null | undefined): File[]
{
    return Array.from(files ?? []).filter((file) => file.type.startsWith('image/'));
}
