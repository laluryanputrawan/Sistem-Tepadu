ALTER TABLE `data_penduduk`
ADD COLUMN `tempat_lahir` varchar(150) DEFAULT NULL AFTER `nama`,
ADD COLUMN `agama` varchar(50) DEFAULT NULL AFTER `tgl_lahir`,
ADD COLUMN `pendidikan` varchar(150) DEFAULT NULL AFTER `agama`,
ADD COLUMN `golongan_darah` varchar(5) DEFAULT NULL AFTER `pendidikan`,
ADD COLUMN `status_perkawinan` varchar(50) DEFAULT NULL AFTER `golongan_darah`,
ADD COLUMN `tanggal_perkawinan` date DEFAULT NULL AFTER `status_perkawinan`,
ADD COLUMN `kewarganegaraan` varchar(50) DEFAULT 'WNI' AFTER `tanggal_perkawinan`,
ADD COLUMN `no_paspor` varchar(50) DEFAULT NULL AFTER `kewarganegaraan`,
ADD COLUMN `no_kitap` varchar(50) DEFAULT NULL AFTER `no_paspor`,
ADD COLUMN `ayah` varchar(255) DEFAULT NULL AFTER `no_kitap`,
ADD COLUMN `ibu` varchar(255) DEFAULT NULL AFTER `ayah`;